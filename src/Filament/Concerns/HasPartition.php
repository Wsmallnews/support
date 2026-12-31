<?php

namespace Wsmallnews\Support\Filament\Concerns;

/**
 * Declares that a panel component has no partition of its own.
 *
 * Components using this trait are registered in main and resolve their
 * permission scope from main, regardless of the host registration.
 */
trait HasPartition
{
    public static function hasPartition(): bool
    {
        return false;
    }
}
