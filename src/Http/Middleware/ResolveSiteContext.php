<?php

namespace Wsmallnews\Support\Http\Middleware;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use Wsmallnews\Support\Exceptions\InvalidSiteException;
use Wsmallnews\Support\Features\Site\Frontend;
use Wsmallnews\Support\Features\Site\Site;
use Wsmallnews\Support\Features\Site\SiteContext;
use Wsmallnews\Support\Features\Site\SiteRegistry;
use Wsmallnews\Support\Support\Utils as SupportUtils;

/**
 * Resolve the site context of a frontend request in one pass:
 *
 * 1. the site — by the request host + path prefix of a registered frontend,
 *    or by an explicit plugin parameter: `sn-resolve-site-context:sn-app`;
 * 2. the tenant — only when the site is in Tenant mode, bound from the route's
 *    {tenant} parameter and narrowed by the site's tenant type.
 *
 * Both are written to SiteContext once, so downstream code has a single source.
 * Registered as a Livewire persistent middleware: updates hit /livewire/update
 * without the original route, but Livewire replays the original path/method.
 */
class ResolveSiteContext
{
    public function __construct(protected SiteRegistry $registry) {}

    public function handle($request, Closure $next, ?string $pluginId = null): Response
    {
        $frontend = $pluginId !== null
            ? $this->frontendFor($pluginId, $request)
            : $this->registry->frontends()->match($request->getHost(), $request->path());

        $site = $frontend === null ? null : $this->registry->get($frontend->siteKey);

        if ($site instanceof Site) {
            app(SiteContext::class)->set($site, $frontend, $this->resolveTenant($request, $site));
        }

        return $next($request);
    }

    /**
     * Frontend entry of the plugin named by the middleware parameter.
     *
     * The request's host + prefix always wins when it matches; a plugin has one
     * frontend per site, so a plugin serving several sites is only ambiguous
     * when neither the request nor the registry can pick one.
     */
    protected function frontendFor(string $pluginId, $request): ?Frontend
    {
        $matched = $this->registry->frontends()->match($request->getHost(), $request->path());

        if ($matched !== null) {
            return $matched->pluginId === $pluginId ? $matched : null;
        }

        $frontends = $this->registry->frontends()->forPlugin($pluginId);

        if (count($frontends) > 1) {
            throw new RuntimeException(sprintf(
                'Plugin [%s] registered %d frontends; the request host and path do not identify one.',
                $pluginId,
                count($frontends)
            ));
        }

        return $frontends === [] ? null : reset($frontends);
    }

    /** Tenant of a Tenant-mode site; null for Platform and Aggregate sites. */
    protected function resolveTenant($request, Site $site): ?Model
    {
        if (! $site->mode->isTenant()) {
            return null;
        }

        $value = $request->route()?->parameter('tenant');

        if ($value instanceof Model) {
            return $value;
        }

        if (blank($value)) {
            throw InvalidSiteException::tenantRequired($site->id());
        }

        $model = SupportUtils::getTenantModel();

        if ($model === null) {
            throw InvalidSiteException::tenantRequired($site->id());
        }

        $tenant = app($model)->newQuery()
            ->when($site->tenantType !== null, fn ($query) => $query->where('type', $site->tenantType))
            ->where('slug', $value)
            ->first();

        if ($tenant === null) {
            throw (new ModelNotFoundException)->setModel($model, [$value]);
        }

        return $tenant;
    }
}
