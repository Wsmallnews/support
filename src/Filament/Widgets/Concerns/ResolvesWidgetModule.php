<?php

namespace Wsmallnews\Support\Filament\Widgets\Concerns;

use Livewire\Attributes\Locked;

/**
 * Module declared by the page that renders a panel widget, passed in because a
 * panel request has no frontend context to infer it from.
 */
trait ResolvesWidgetModule
{
    #[Locked]
    public ?string $moduleId = null;

    public function getModuleId(): ?string
    {
        return $this->moduleId;
    }
}
