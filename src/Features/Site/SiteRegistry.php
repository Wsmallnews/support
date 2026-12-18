<?php

namespace Wsmallnews\Support\Features\Site;

use Closure;
use Filament\Facades\Filament;
use Filament\Panel;
use Wsmallnews\Support\Exceptions\InvalidSiteException;

/**
 * Registry of sites, keyed by site key.
 *
 * Exactly one site exists per panel: the panel is the data space. The site key
 * defaults to the panel id and may be pinned through the panel's snSite() macro,
 * so renaming a panel does not orphan its rows. Sites are declared through the
 * panel's snSite() macro (deferred until boot, because ->id() may be chained
 * after it) and frozen here once the application boots.
 *
 * Frontends live in their own registry; this one only answers "which data
 * space", never "which URL".
 */
final class SiteRegistry
{
    /** @var array<string, Site> site key => site */
    private array $sites = [];

    /** @var array<string, string> panel id => site key */
    private array $panelSites = [];

    /** @var array<int, array{panel: Panel, configure: Closure}> spl_object_id => pending declaration */
    private array $deferred = [];

    public function __construct(private readonly FrontendRegistry $frontends) {}

    /**
     * Remember a panel's snSite() closure. It runs at boot, when every panel id
     * and every plugin is known, so validation sees the final configuration.
     */
    public function defer(Panel $panel, Closure $configure): void
    {
        $this->deferred[spl_object_id($panel)] = ['panel' => $panel, 'configure' => $configure];
    }

    /** Freeze every deferred declaration; called once from the service provider. */
    public function boot(): void
    {
        foreach ($this->deferred as $pending) {
            $this->resolvePanel($pending['panel'], $pending['configure']);
        }

        $this->deferred = [];
    }

    /** Site of a panel, declared or defaulted; registers it on first use. */
    public function forPanel(Panel $panel, ?Closure $configure = null): Site
    {
        $panelId = $panel->getId();

        if ($panelId === '') {
            throw new InvalidSiteException('A panel must declare an id before its site can be resolved.');
        }

        $siteKey = $this->panelSites[$panelId] ?? null;

        if ($siteKey !== null && isset($this->sites[$siteKey])) {
            return $this->sites[$siteKey];
        }

        return $this->resolvePanel($panel, $configure);
    }

    public function register(Site $site): void
    {
        $existing = $this->sites[$site->key] ?? null;

        if ($existing !== null) {
            throw InvalidSiteException::alreadyRegistered($site->key, $existing->panelId);
        }

        $this->sites[$site->key] = $site;
        $this->panelSites[$site->panelId] = $site->key;
    }

    private function resolvePanel(Panel $panel, ?Closure $configure): Site
    {
        $config = new SiteConfig($panel->getId());

        if ($configure !== null) {
            $configure($config);
        }

        $site = $config->toSite(
            $panel->getId(),
            $panel->hasTenancy() ? SiteMode::Tenant : SiteMode::Platform,
        );

        $this->register($site);

        return $site;
    }

    /** @return array<string, Site> */
    public function all(): array
    {
        return $this->sites;
    }

    public function get(?string $key): ?Site
    {
        return $key === null ? null : ($this->sites[$key] ?? null);
    }

    public function require(string $key): Site
    {
        return $this->sites[$key] ?? throw InvalidSiteException::unknown($key);
    }

    /** Site of the current panel; null outside Filament. */
    public function current(): ?Site
    {
        $panel = Filament::getCurrentPanel();

        return $panel === null ? null : $this->forPanel($panel);
    }

    public function frontends(): FrontendRegistry
    {
        return $this->frontends;
    }

    public function flush(): void
    {
        $this->sites = [];
        $this->panelSites = [];
        $this->deferred = [];
        $this->frontends->flush();
    }
}
