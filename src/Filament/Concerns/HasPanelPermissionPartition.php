<?php

namespace Wsmallnews\Support\Filament\Concerns;

use Livewire\Attributes\Locked;

/**
 * Lets the host pass its permission partition to an embedded panel component.
 *
 * This is separate from AuthorizesPanelActions: a component only receives the
 * partition override when it is explicitly embedded under a host registration.
 */
trait HasPanelPermissionPartition
{
    /** Permission partition supplied by the host; null follows the component's own registration. */
    #[Locked]
    public ?string $permissionPartition = null;

    /**
     * Extra PermissionManager overrides for this component's permission checks.
     *
     * @return array{site?: string, partition?: string}
     */
    protected function getPanelPermissionOverrides(): array
    {
        return filled($this->permissionPartition)
            ? ['partition' => (string) $this->permissionPartition]
            : [];
    }
}
