<?php

namespace Wsmallnews\Support\Filament;

use Wsmallnews\Support\Filament\Resources\Compositions\CompositionResource;
use Wsmallnews\Support\Filament\Resources\Pages\PageResource;
use Wsmallnews\Support\Filament\Resources\ResourceBundle;

/**
 * Site-page resources carried by support: every site plugin mounts its own copy
 * in its own partition (cms main/cms, shop shop, ...) and its own module id.
 */
class SupportBundle extends ResourceBundle
{
    protected array $resources = [
        CompositionResource::class => [],
        PageResource::class => [],
    ];

    public static function make(): static
    {
        return parent::make()->relates(PageResource::class, [
            'composition' => CompositionResource::class,
        ]);
    }
}
