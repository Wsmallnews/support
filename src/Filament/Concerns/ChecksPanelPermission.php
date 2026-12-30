<?php

namespace Wsmallnews\Support\Filament\Concerns;

use Filament\Facades\Filament;
use Wsmallnews\Support\Features\Permission\PermissionManager;

/**
 * Explicit permission checks for custom panel components and actions that do not go through a model policy.
 */
trait ChecksPanelPermission
{
    /**
     * @param  array{site?: string, partition?: string}  $overrides
     */
    protected static function authorizePanelPermission(string $ability, ?string $componentClass = null, array $overrides = []): void
    {
        $componentClass ??= static::class;

        abort_unless(
            app(PermissionManager::class)->check(Filament::auth()->user(), $ability, $componentClass, $overrides),
            403,
        );
    }

    /**
     * @param  array{site?: string, partition?: string}  $overrides
     */
    protected static function canPanelPermission(string $ability, ?string $componentClass = null, array $overrides = []): bool
    {
        return app(PermissionManager::class)->check(Filament::auth()->user(), $ability, $componentClass ?? static::class, $overrides);
    }
}
