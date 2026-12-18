<?php

namespace Wsmallnews\Support\Facades;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Facade;
use Wsmallnews\Support\Features\Site\Site;

/**
 * @method static static register(string $module, array $typeInfo)
 * @method static static registers(string $module, array $typeInfos)
 * @method static Collection getModules()
 * @method static Collection getTypes(string $module)
 * @method static array|null getType(string $module, string $type)
 * @method static array getTypesOptions(string $module)
 * @method static bool hasTypeForms(string $module, string $type, Site $site, array $arguments = [])
 * @method static array getTypeForms(string $module, string $type, Site $site, array $arguments = [])
 *
 * @see \Wsmallnews\Support\Features\Composition\CompositionRegistry
 */
class CompositionRegistry extends Facade
{
    protected static function getFacadeAccessor()
    {
        return \Wsmallnews\Support\Features\Composition\CompositionRegistry::class;
    }
}
