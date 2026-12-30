<?php

namespace Wsmallnews\Support\Filament\Resources\Roles;

use BackedEnum;
use Filament\Facades\Filament;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;
use Wsmallnews\Support\Features\Permission\PermissionManager;
use Wsmallnews\Support\Filament\Concerns\HasPartition;
use Wsmallnews\Support\Filament\Resources\ResourceConfiguration;
use Wsmallnews\Support\Filament\Resources\Roles\Schemas\RoleForm;
use Wsmallnews\Support\Filament\Resources\Roles\Tables\RolesTable;

abstract class BaseResource extends Resource
{
    use HasPartition;

    protected static ?string $configurationClass = ResourceConfiguration::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static string | BackedEnum | null $activeNavigationIcon = Heroicon::ShieldCheck;

    protected static ?string $slug = 'roles';

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?int $navigationSort = 99;

    public static function getModel(): string
    {
        return (string) config('permission.models.role');
    }

    /** Role 通过 Spatie team_id 归属租户，不使用 Filament 的租户关系自动 scope。 */
    public static function isScopedToTenant(): bool
    {
        return false;
    }

    public static function getModelLabel(): string
    {
        return static::$modelLabel ?? __('sn-support::permission.role.model_label');
    }

    public static function getPluralModelLabel(): string
    {
        return static::$pluralModelLabel ?? __('sn-support::permission.role.plural_model_label');
    }

    public static function getNavigationLabel(): string
    {
        return static::$navigationLabel ?? __('sn-support::permission.role.navigation_label');
    }

    public static function getNavigationGroup(): string | UnitEnum | null
    {
        return static::$navigationGroup ?? __('sn-support::permission.role.navigation_group');
    }

    public static function form(Schema $schema): Schema
    {
        return RoleForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return RolesTable::configure($table);
    }

    public static function getEloquentQuery(): Builder
    {
        $panel = Filament::getCurrentPanel();

        if (! $panel) {
            return static::getModel()::query()->whereRaw('1 = 0');
        }

        $manager = app(PermissionManager::class);
        $query = parent::getEloquentQuery()->where('guard_name', $manager->guard($panel));

        if (config('permission.teams')) {
            $teamId = $manager->teamId($panel);

            if ($teamId === null) {
                return $query->whereRaw('1 = 0');
            }

            $query->where(config('permission.column_names.team_foreign_key', 'team_id'), $teamId);
        }

        return $query;
    }
}
