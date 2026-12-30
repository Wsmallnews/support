<?php

namespace Wsmallnews\Support\Filament\Concerns;

/**
 * Gates a panel page through the permission node of its registered group.
 */
trait AuthorizesPanelPage
{
    use ChecksPanelPermission;

    public static function canAccess(): bool
    {
        return static::canPanelPermission(static::getPermissionAbility());
    }

    /** Ability checked when entering the page. */
    public static function getPermissionAbility(): string
    {
        return 'viewAny';
    }
}
