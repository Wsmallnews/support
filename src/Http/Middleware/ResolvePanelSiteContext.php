<?php

namespace Wsmallnews\Support\Http\Middleware;

use Closure;
use Filament\Facades\Filament;
use Filament\Panel;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Wsmallnews\Support\Features\Site\SiteContext;
use Wsmallnews\Support\Features\Site\SiteRegistry;

/**
 * A panel is a site: bind the panel-derived site (and its tenant) once per
 * request so services, components and settings share one context.
 *
 * Filament has already resolved the current panel when its middleware stack
 * runs, so the site key is the panel id and the mode mirrors the panel tenancy.
 * The panel module is derived from the matched resource/page route when possible;
 * SiteContext::panelModule() can also resolve it later from Filament's identified
 * configuration on Livewire updates.
 */
class ResolvePanelSiteContext
{
    public function __construct(protected SiteRegistry $registry) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($panel = Filament::getCurrentPanel()) {
            $site = $this->registry->forPanel($panel);

            app(SiteContext::class)->setPanel(
                $site,
                $panel->hasTenancy() ? Filament::getTenant() : null,
                $this->moduleId($request, $panel),
            );
        }

        return $next($request);
    }

    /** Resolve the plugin that owns the matched panel resource/page route. */
    protected function moduleId(Request $request, Panel $panel): ?string
    {
        $routeName = $request->route()?->getName();
        $prefix = "filament.{$panel->getId()}.";

        if (! is_string($routeName) || ! str_starts_with($routeName, $prefix)) {
            return null;
        }

        $name = Str::after($routeName, $prefix);

        if (str_starts_with($name, 'resources.')) {
            return $this->moduleFromConfigurations(
                $panel->getResourceConfigurations(),
                Str::before(Str::after($name, 'resources.'), '.'),
            );
        }

        if (str_starts_with($name, 'pages.')) {
            return $this->moduleFromConfigurations(
                $panel->getPageConfigurations(),
                Str::after($name, 'pages.'),
            );
        }

        return null;
    }

    /** @param array<string, object> $configurations */
    protected function moduleFromConfigurations(array $configurations, string $slug): ?string
    {
        if ($slug === '') {
            return null;
        }

        foreach ($configurations as $configuration) {
            $configuredSlug = (string) $configuration->getSlug();

            if ($configuredSlug !== $slug && ! str_starts_with($configuredSlug, "{$slug}/")) {
                continue;
            }

            return method_exists($configuration, 'getModuleId')
                ? $configuration->getModuleId()
                : null;
        }

        return null;
    }
}
