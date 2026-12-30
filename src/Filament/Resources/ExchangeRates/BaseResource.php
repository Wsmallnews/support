<?php

namespace Wsmallnews\Support\Filament\Resources\ExchangeRates;

use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;
use Wsmallnews\Support\Filament\Concerns\HasPartition;
use Wsmallnews\Support\Filament\Resources\ExchangeRates\Schemas\ExchangeRateForm;
use Wsmallnews\Support\Filament\Resources\ExchangeRates\Tables\ExchangeRatesTable;
use Wsmallnews\Support\Models\ExchangeRate;

abstract class BaseResource extends Resource
{
    use HasPartition;

    /** Exchange rates are a global dictionary (no team_id column): never add a tenant scope. */
    protected static bool $isScopedToTenant = false;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;

    protected static string | BackedEnum | null $activeNavigationIcon = Heroicon::ArrowsRightLeft;

    protected static ?string $slug = 'exchange-rates';

    protected static ?int $navigationSort = 3;

    public static function getModel(): string
    {
        return ExchangeRate::class;
    }

    public static function getModelLabel(): string
    {
        return static::$modelLabel ?? __('sn-support::exchange_rate.resource.model_label');
    }

    public static function getPluralModelLabel(): string
    {
        return static::$pluralModelLabel ?? __('sn-support::exchange_rate.resource.plural_model_label');
    }

    public static function getNavigationLabel(): string
    {
        return static::$navigationLabel ?? __('sn-support::exchange_rate.resource.navigation_label');
    }

    public static function getNavigationGroup(): string | UnitEnum | null
    {
        return static::$navigationGroup ?? __('sn-support::exchange_rate.resource.navigation_group');
    }

    public static function form(Schema $schema): Schema
    {
        return ExchangeRateForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ExchangeRatesTable::configure($table);
    }
}
