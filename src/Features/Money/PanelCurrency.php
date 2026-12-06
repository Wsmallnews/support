<?php

namespace Wsmallnews\Support\Features\Money;

use Livewire\Component;

/**
 * The currency a panel page works in.
 *
 * A panel carries no site context by design (see SiteScope::scopeSiteContext), so money
 * components cannot ask the context which currency to use. The page itself knows: its
 * resource is registered for exactly one site, and that site declares the currency its
 * amounts are stored in. This resolves that currency from the Livewire page, so a field
 * or column inherits it without every caller passing it down the schema.
 *
 * Returns null outside a resource page (console commands, plain Livewire, tests); a money
 * component then asks the context, which throws rather than borrowing a currency when no
 * site is bound — the panel has no global currency to fall back to.
 */
final class PanelCurrency
{
    public static function of(?Component $livewire): ?string
    {
        if ($livewire === null || ! method_exists($livewire, 'getResource')) {
            return null;
        }

        $resource = $livewire::getResource();

        if (! is_string($resource) || ! method_exists($resource, 'getSite')) {
            return null;
        }

        $site = $resource::getSite();

        return $site === null ? null : CurrencyResolver::forSite($site)['default'];
    }
}
