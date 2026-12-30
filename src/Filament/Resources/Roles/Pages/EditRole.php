<?php

namespace Wsmallnews\Support\Filament\Resources\Roles\Pages;

use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Arr;
use Wsmallnews\Support\Features\Permission\PermissionManager;
use Wsmallnews\Support\Features\Permission\PermissionSynchronizer;
use Wsmallnews\Support\Filament\Resources\Roles\RoleResource;

class EditRole extends EditRecord
{
    protected static string $resource = RoleResource::class;

    /** @var array<int, string> */
    protected array $selectedPermissions = [];

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['permissions'] = $this->record->permissions()->pluck('name')->all();

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->selectedPermissions = array_values(array_filter((array) ($data['permissions'] ?? [])));

        return Arr::only($data, ['name']);
    }

    protected function afterSave(): void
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
