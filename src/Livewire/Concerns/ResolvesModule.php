<?php

namespace Wsmallnews\Support\Livewire\Concerns;

use Livewire\Attributes\Locked;
use RuntimeException;
use Wsmallnews\Support\Features\Site\SiteContext;

/**
 * Module id of an embeddable component.
 *
 * An explicit module always wins. Without one, the preferred frontend (request
 * frontend, or the panel module's frontend) identifies the owner; the module is
 * never inferred by scanning arbitrary site modules.
 *
 * Requires ScopedBySite (every Support Livewire component has it).
 */
trait ResolvesModule
{
    #[Locked]
    public ?string $module = null;

    public function getModuleId(): string
    {
        return $this->module
            ?? app(SiteContext::class)->preferredFrontend()?->pluginId
            ?? throw new RuntimeException(sprintf(
                'Component [%s] needs an explicit module or a preferred frontend.',
                static::class
            ));
    }
}
