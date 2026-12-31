<?php

namespace Wsmallnews\Support\Filament\Resources\Concerns;

use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Builder;
use Wsmallnews\Support\Features\Site\SiteContext;

/**
 * Scopes a resource query to the panel's site and the ownership rule of its mode.
 *
 * This is the site-only base: it does not require registration configuration and
 * adds a partition condition only when the caller passes one explicitly.
 */
trait ScopedSiteQueries
{
    protected static function applySiteScopeToQuery(Builder $query, ?string $partition = null): Builder
    {
        $panel = Filament::getCurrentPanel();

        $withTenant = ! (
            $panel?->hasTenancy()
            && $query->getModel()::hasGlobalScope($panel->getTenancyScopeName())
        );

        return app(SiteContext::class)->applySiteScope($query, $partition, $withTenant);
    }
}
