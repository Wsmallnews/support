<?php

namespace Wsmallnews\Support\Filament\Resources\Concerns;

use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Builder;
use Wsmallnews\Support\Filament\Concerns\RequiresConfiguration;

/**
 * Scopes a resource query to the panel's site and the partition declared at registration.
 *
 * The site is the request's data space, bound by ResolvePanelSiteContext; the
 * partition stays a registration/class identity because it is not part of the
 * request context. A panel request always has a site, so a missing binding fails
 * closed instead of borrowing another panel's data.
 *
 * Tenant handling is split with Filament: every resource model already carries
 * the panel's tenancy global scope, so adding our own tenant condition would
 * only duplicate the same predicate (and would defeat a resource that opted out
 * with isScopedToTenant(false)). The tenant rule is therefore applied only when
 * the panel has no tenancy — there it keeps the panel on platform rows instead
 * of leaking another tenant's data.
 */
trait ScopedQueries
{
    use RequiresConfiguration;

    protected static function applyScopeToQuery(Builder $query): Builder
    {
        return $query->siteContext(
            static::getPartition(),
            withTenant: ! Filament::getCurrentPanel()?->hasTenancy(),
        );
    }
}
