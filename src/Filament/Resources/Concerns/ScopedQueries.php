<?php

namespace Wsmallnews\Support\Filament\Resources\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Wsmallnews\Support\Filament\Concerns\RequiresConfiguration;

/**
 * Scopes a resource query to the panel's site and the partition declared at registration.
 *
 * The site is the request's data space, bound by ResolvePanelSiteContext; the
 * partition stays a registration/class identity because it is not part of the
 * request context. A panel request always has a site, so a missing binding fails
 * closed instead of borrowing another panel's data.
 */
trait ScopedQueries
{
    use RequiresConfiguration;
    use ScopedSiteQueries;

    protected static function applyScopeToQuery(Builder $query): Builder
    {
        return static::applySiteScopeToQuery($query, static::getPartition());
    }
}
