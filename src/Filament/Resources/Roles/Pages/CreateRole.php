<?php

namespace Wsmallnews\Support\Filament\Resources\Roles\Pages;

use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Arr;
use Wsmallnews\Support\Features\Permission\PermissionManager;
use Wsmallnews\Support\Features\Permission\PermissionSynchronizer;
use Wsmallnews\Support\Filament\Resources\Roles\RoleResource;

class CreateRole extends CreateRecord
{
    protected static string $resource = RoleResource::class;

    /** @var array<int, string> */
    protected array $selectedPermissions = [];

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->selectedPermissions = array_values(array_filter((array) ($data['permissions'] ?? [])));

        $manager = app(PermissionManager::class);
        $panel = Filament::getCurrentPanel();

        $attributes = Arr::only($data, ['name']);
        $attributes['guard_name'] = $manager->guard($panel);

        if (config('permission.teams')) {
            $teamId = $manager->teamId($panel);
            abort_if($teamId === null, 403);

            $attributes[config('permission.column_names.team_foreign_key', 'team_id')] = $teamId;
        }

        return $attributes;
    }

    protected function afterCreate(): void
    {
        $manager = app(PermissionManager::class);

        if (config('permission.teams')) {
            $manager->applyTeam(
                $this->record->getAttribute(config('permission.column_names.team_foreign_key', 'team_id')),
            );
        }

        app(PermissionSynchronizer::class)->ensurePermissions($this->selectedPermissions, $this->record->guard_name);

        $this->record->syncPermissions($this->selectedPermissions);
    }
}
