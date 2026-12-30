<?php

namespace Wsmallnews\Support\Filament\Concerns;

/**
 * Gates a panel widget through the permission node of its registered group.
 */
trait AuthorizesPanelWidget
{
    use ChecksPanelPermission;
    use HasPartition;

    public static function canView(): bool
    {
        return static::canPanelPermission(static::getPermissionAbility());
    }

    public static function getPermissionAbility(): string
    {
        return 'viewAny';
    }
}
