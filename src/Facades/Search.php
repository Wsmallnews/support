<?php

namespace Wsmallnews\Support\Facades;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Facade;
use Wsmallnews\Support\Features\Search\SearchRegistry;
use Wsmallnews\Support\Features\Search\SearchSource;
use Wsmallnews\Support\Features\Site\Site;

/**
 * Every call names its module first; one site may host several frontends, so the
 * module is never derived by scanning registered modules.
 *
 * @method static static config(string $module, array $config, Site $site)
 * @method static static register(string $module, array|SearchSource $source, Site $site)
 * @method static static registers(string $module, array $sources, Site $site)
 * @method static mixed getConfig(string $module, Site $site, ?string $key = null, mixed $default = null)
 * @method static mixed resolveConfig(string $module, Site $site, string $key, mixed $default = null)
 * @method static Collection<string, Collection<int, \Wsmallnews\Support\Features\Search\SearchResult>> search(string $module, Site $site, string $query, ?int $limit = null)
 * @method static Collection<int, SearchSource> getSources(string $module, Site $site)
 * @method static array itemRenderers(string $module, Site $site)
 * @method static ?string resolvePage(string $module, Site $site, ?string $query = null)
 *
 * @see SearchRegistry
 */
class Search extends Facade
{
    protected static function getFacadeAccessor()
    {
        return SearchRegistry::class;
    }
}
