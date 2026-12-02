<?php

namespace Wsmallnews\Support\Facades;

use Illuminate\Support\Facades\Facade;
use Wsmallnews\Support\Features\Site\Site;

/**
 * @method static static config(string $module, array|\Closure $config, Site $site)
 *
 * @see \Wsmallnews\Support\Features\Seo\SeoRegistry
 */
class SeoRegistry extends Facade
{
    protected static function getFacadeAccessor()
    {
        return \Wsmallnews\Support\Features\Seo\SeoRegistry::class;
    }
}
