<?php

namespace Wsmallnews\Support\Features\Site;

use Closure;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Wsmallnews\Support\Exceptions\InvalidSiteException;

/**
 * Request-scoped site context.
 *
 * Inside a panel the site is always bound (the panel is the site) and there is
 * no request frontend; the panel's owning module and URL frontend are available
 * separately. On the frontend the middleware binds both the site and the
 * matching frontend entry. Console/queue code passes an explicit site through
 * run() — nothing is ever guessed from a scope column.
 */
final class SiteContext
{
    /**
     * How each auth user type becomes the current identity (member, user, store, ...).
     *
     * @var array<string, Closure(Site, string): ?Model>
     */
    private static array $authUserResolvers = [];

    private ?Site $site = null;

    private ?Frontend $frontend = null;

    private ?Model $tenant = null;

    private ?Model $authUser = null;

    private bool $authUserResolved = false;

    private bool $panel = false;

    private ?string $panelModule = null;

    private ?Frontend $panelFrontend = null;

    public static function registerAuthUser(string $type, Closure $resolver): void
    {
        self::$authUserResolvers[$type] = $resolver;
    }

    public function set(Site $site, ?Frontend $frontend = null, ?Model $tenant = null): void
    {
        $this->site = $site;
        $this->frontend = $frontend;
        $this->tenant = $site->mode->isTenant() ? $tenant : null;

        $this->panel = false;
        $this->panelModule = null;
        $this->panelFrontend = null;

        $this->authUser = null;
        $this->authUserResolved = false;
    }

    /**
     * Bind a panel request: the site is still the data space, but the request is
     * not a frontend. The panel module (and the frontend its URLs should use) is
     * tracked separately so frontend() keeps its frontend-only meaning.
     */
    public function setPanel(Site $site, ?Model $tenant = null, ?string $panelModule = null): void
    {
        $this->set($site, null, $tenant);

        $this->panel = true;
        $this->panelModule = $panelModule;
        $this->panelFrontend = $panelModule === null ? null : $site->frontend($panelModule);
    }

    /** Bind a site by key, resolving its tenant through the current panel. */
    public function setKey(string $siteKey, ?Frontend $frontend = null, ?Model $tenant = null): void
    {
        $this->set(app(SiteRegistry::class)->require($siteKey), $frontend, $tenant);
    }

    public function reset(): void
    {
        $this->site = null;
        $this->frontend = null;
        $this->tenant = null;
        $this->panel = false;
        $this->panelModule = null;
        $this->panelFrontend = null;
        $this->authUser = null;
        $this->authUserResolved = false;
    }

    /**
     * Run a callback with the given site bound, restoring the previous context afterwards.
     *
     * Passing a module also binds that module's frontend on the site, so
     * frontend options are available inside the callback. Whether to loop sites
     * or frontends is the caller's decision.
     */
    public function run(Site | string $site, callable $callback, ?Model $tenant = null, ?string $module = null): mixed
    {
        $previous = [
            $this->site,
            $this->frontend,
            $this->tenant,
            $this->authUser,
            $this->authUserResolved,
            $this->panel,
            $this->panelModule,
            $this->panelFrontend,
        ];

        $resolvedSite = $site instanceof Site
            ? $site
            : app(SiteRegistry::class)->require($site);

        $frontend = null;

        if ($module !== null) {
            $frontend = $resolvedSite->frontend($module)
                ?? throw new InvalidSiteException(
                    "Module [{$module}] has no frontend on site [{$resolvedSite->key}]."
                );
        }

        $this->set($resolvedSite, $frontend, $tenant);

        try {
            return $callback($this->site, $this);
        } finally {
            [
                $this->site,
                $this->frontend,
                $this->tenant,
                $this->authUser,
                $this->authUserResolved,
                $this->panel,
                $this->panelModule,
                $this->panelFrontend,
            ] = $previous;
        }
    }

    public function has(): bool
    {
        return $this->site !== null;
    }

    public function site(): ?Site
    {
        return $this->site;
    }

    public function siteKey(): ?string
    {
        return $this->site?->key;
    }

    public function requireSite(string $operation = 'read'): Site
    {
        return $this->site ?? throw InvalidSiteException::noCurrentSite($operation);
    }

    /** Frontend entry of the current request; null inside a panel. */
    public function frontend(): ?Frontend
    {
        return $this->frontend;
    }

    public function requireFrontend(): Frontend
    {
        return $this->frontend
            ?? throw new InvalidSiteException('No frontend is bound: frontend routes must run behind sn-resolve-site-context.');
    }

    /** Whether this request came through a panel rather than a frontend route. */
    public function isPanel(): bool
    {
        return $this->panel;
    }

    /**
     * Plugin that owns the current panel resource/page.
     *
     * A panel can host several plugins, so this is resolved from Filament's
     * current resource/page configuration; dashboard and auth pages have none.
     */
    public function panelModule(): ?string
    {
        if (! $this->panel || $this->site === null) {
            return null;
        }

        if ($this->panelModule !== null) {
            return $this->panelModule;
        }

        $panel = Filament::getCurrentPanel();

        if ($panel === null) {
            return null;
        }

        $resourceKey = Filament::getCurrentResourceConfigurationKey();

        if ($resourceKey !== null) {
            $module = $this->moduleIdOf($panel->getResourceConfigurations()[$resourceKey] ?? null);

            if ($module !== null) {
                return $this->panelModule = $module;
            }
        }

        $pageKey = Filament::getCurrentPageConfigurationKey();

        if ($pageKey !== null) {
            $module = $this->moduleIdOf($panel->getPageConfigurations()[$pageKey] ?? null);

            if ($module !== null) {
                return $this->panelModule = $module;
            }
        }

        return null;
    }

    /**
     * Frontend the current panel module's URLs should use.
     *
     * This is a URL-building preference, not the request's frontend: frontend()
     * stays null in a panel, so auth guards keep using the panel guard.
     */
    public function panelFrontend(): ?Frontend
    {
        if (! $this->panel || $this->site === null) {
            return null;
        }

        if ($this->panelFrontend !== null) {
            return $this->panelFrontend;
        }

        $module = $this->panelModule();

        return $module === null
            ? null
            : $this->panelFrontend = $this->site->frontend($module);
    }

    /**
     * Frontend to use for frontend-aware work in either request type.
     *
     * Uses the current request's frontend on the frontend, and the panel module's
     * frontend inside a panel. Unlike {@see frontend()}, this may be non-null in a
     * panel; only use it for URL building or frontend metadata, never as the
     * request's auth frontend (panel auth still follows the panel guard).
     */
    public function preferredFrontend(): ?Frontend
    {
        return $this->frontend ?? $this->panelFrontend();
    }

    /**
     * Named route URL of the preferred frontend.
     *
     * Never searches other frontends: null when there is no preferred frontend,
     * or when the exact route name was not registered. For an explicitly chosen
     * module use {@see Site::route()} instead.
     */
    public function route(string $routeName, mixed $parameters = [], bool $absolute = true): ?string
    {
        $frontend = $this->preferredFrontend();

        if ($frontend === null) {
            return null;
        }

        if (! app('router')->has($frontend->routeName($routeName))) {
            return null;
        }

        return $this->requireSite()->route($frontend->pluginId, $routeName, $parameters, $absolute);
    }

    private function moduleIdOf(?object $configuration): ?string
    {
        return $configuration !== null && method_exists($configuration, 'getModuleId')
            ? $configuration->getModuleId()
            : null;
    }

    public function mode(): ?SiteMode
    {
        return $this->site?->mode;
    }

    /** Base currency of the current site. */
    public function currency(): string
    {
        return $this->requireSite()->defaultCurrency;
    }

    /** Frontend option of one module; without a site the default is returned. */
    public function getFrontendOption(string $module, string $path, mixed $default = null): mixed
    {
        return $this->site?->getFrontendOption($module, $path, $default) ?? $default;
    }

    public function getGuard(): string
    {
        return $this->frontend?->authGuard ?? 'web';
    }

    public function getAuthUserType(): string
    {
        return $this->frontend?->authUserType ?? 'member';
    }

    public function tenant(): ?Model
    {
        return $this->tenant;
    }

    public function tenantId(): int | string | null
    {
        return $this->tenant?->getKey();
    }

    public function authUser(?Model $authUser): void
    {
        $this->authUser = $authUser;
        $this->authUserResolved = true;
    }

    public function getUser(): ?Model
    {
        if ($this->site === null) {
            return null;
        }

        return Auth::guard($this->getGuard())->user();
    }

    public function getAuthUser(): ?Model
    {
        if ($this->site === null) {
            return null;
        }

        if ($this->authUserResolved) {
            return $this->authUser;
        }

        $type = $this->getAuthUserType();
        $resolver = self::$authUserResolvers[$type] ?? null;

        if ($resolver === null) {
            throw InvalidSiteException::unknownAuthUser($type, $this->site->key);
        }

        $this->authUser = $resolver($this->site, $this->getGuard());
        $this->authUserResolved = true;

        return $this->authUser;
    }

    public function hasAuthUser(): bool
    {
        return $this->getAuthUser() !== null;
    }

    /**
     * Identity acting on the current request, whichever entry it came through:
     * the panel guard user inside a panel, the frontend auth user otherwise.
     *
     * getAuthUser() / getGuard() keep their frontend-only meaning (a panel has no
     * frontend, so they never resolve there); this method is the one lifecycle
     * code such as audit logs should use.
     */
    public function actor(): ?Model
    {
        if ($this->panel) {
            return Filament::auth()->user();
        }

        return $this->getAuthUser();
    }

    public function assertWritable(): void
    {
        if ($this->site?->isReadOnly()) {
            throw InvalidSiteException::readOnly($this->site->key);
        }
    }

    /**
     * Context query: the current site (optionally one of its partitions), plus
     * the ownership rule of the site mode.
     *
     * @param  bool  $withTenant  false when the caller already scopes the tenant axis itself
     */
    public function applySiteScope(Builder $query, ?string $partition = null, bool $withTenant = true): Builder
    {
        $query->where('site', $this->requireSite()->key);

        if (filled($partition)) {
            $query->where('partition', $partition);
        }

        if (! $withTenant) {
            return $query;
        }

        return $this->applyMode($query);
    }

    /**
     * Explicit-site query: the caller knows the data space (panel declaration,
     * a record's own site, a console/queue batch).
     *
     * @param  bool  $withTenant  false for a record-relation query where the parent already fixes the tenant
     */
    public function applyDeclaredSite(
        Builder $query,
        string $siteKey,
        ?string $partition = null,
        bool $withTenant = true,
    ): Builder {
        $query->where('site', $siteKey);

        if (filled($partition)) {
            $query->where('partition', $partition);
        }

        if (! $withTenant) {
            return $query;
        }

        if ($this->site !== null) {
            return $this->applyMode($query);
        }

        $panel = Filament::getCurrentPanel();

        if ($panel?->hasTenancy() && $query->getModel()::hasGlobalScope($panel->getTenancyScopeName())) {
            return $query;
        }

        return $query->tenant();
    }

    /** Site ownership rule: who owns the rows this site may read. */
    protected function applyMode(Builder $query): Builder
    {
        return match ($this->site->mode) {
            SiteMode::Tenant => $this->tenant
                ? $query->where('team_id', $this->tenant->getKey())
                : $query->whereRaw('1 = 0'),
            SiteMode::Platform => $query->whereNull('team_id'),
            SiteMode::Aggregate => $query->whereNotNull('team_id'),
        };
    }
}
