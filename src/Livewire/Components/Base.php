<?php

namespace Wsmallnews\Support\Livewire\Components;

use Wsmallnews\Support\Livewire\Base as BaseComponent;
use Wsmallnews\Support\Livewire\Concerns\ResolvesModule;

/**
 * Package-internal base for support's own embeddable components.
 *
 * Same role as each domain package's Components\Base: site-bound plus module
 * resolution, for this directory only. The public extension point remains
 * Wsmallnews\Support\Livewire\Base.
 *
 * Composition is keyed by module, so getModuleId() uses the explicit module or
 * the preferred frontend. Embedding without either fails closed. */
abstract class Base extends BaseComponent
{
    use ResolvesModule;
}
