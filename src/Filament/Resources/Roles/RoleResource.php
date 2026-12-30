<?php

namespace Wsmallnews\Support\Filament\Resources\Roles;

use Wsmallnews\Support\Filament\Concerns\CanBeConfigured;
use Wsmallnews\Support\Filament\Resources\Roles\Pages\CreateRole;
use Wsmallnews\Support\Filament\Resources\Roles\Pages\EditRole;
use Wsmallnews\Support\Filament\Resources\Roles\Pages\ListRoles;

final class RoleResource extends BaseResource
{
    use CanBeConfigured;

    public static function getPages(): array
    {
        return [
            'index' => ListRoles::route('/'),
            'create' => CreateRole::route('/create'),
            'edit' => EditRole::route('/{record}/edit'),
        ];
    }
}
