<?php

namespace Wsmallnews\Support\Facades;

use Illuminate\Support\Facades\Facade;
use Wsmallnews\Support\Features\Money\Pricing\Priceable;

/**
 * @method static void register(Priceable $priceable)
 * @method static array all()
 * @method static bool has(string $model)
 * @method static Priceable for(string $model)
 *
 * @see \Wsmallnews\Support\Features\Money\Pricing\PriceableRegistry
 */
class PriceableRegistry extends Facade
{
    protected static function getFacadeAccessor()
    {
        return \Wsmallnews\Support\Features\Money\Pricing\PriceableRegistry::class;
    }
}
