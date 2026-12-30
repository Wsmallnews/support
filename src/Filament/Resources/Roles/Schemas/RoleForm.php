<?php

namespace Wsmallnews\Support\Filament\Resources\Roles\Schemas;

use Filament\Forms;
use Filament\Schemas;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Unique;
use Wsmallnews\Support\Features\Permission\PermissionManager;

class RoleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Schemas\Components\Section::make(__('sn-support::permission.role.form.section'))
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label(__('sn-support::permission.role.form.name'))
                            ->required()
                            ->maxLength(255)
                            ->unique(
                                table: fn (): string => config('permission.table_names.roles'),
                                ignoreRecord: true,
                                modifyRuleUsing: function (Unique $rule): Unique {
                                    $manager = app(PermissionManager::class);

                                    $rule->where('guard_name', $manager->guard());

                                    if (config('permission.teams')) {
                                        $rule->where(
                                            config('permission.column_names.team_foreign_key', 'team_id'),
                                            $manager->teamId(),
                                        );
                                    }

                                    return $rule;
                                },
                            ),
                        Forms\Components\CheckboxList::make('permissions')
                            ->label(__('sn-support::permission.role.form.permissions'))
                            ->options(fn (): array => static::permissionOptions())
                            ->searchable()
                            ->bulkToggleable()
                            ->columns(3)
                            ->columnSpanFull(),
                    ])
                    ->columns(1)
                    ->columnSpanFull(),
            ]);
    }

    /** @return array<string, string> */
    protected static function permissionOptions(): array
    {
        $options = [];

        foreach (app(PermissionManager::class)->panelPermissionGroups() as $group) {
            foreach ($group['options'] as $name => $label) {
                $options[$name] = $group['label'] . ' · ' . $label;
            }
        }

        return $options;
    }
}
