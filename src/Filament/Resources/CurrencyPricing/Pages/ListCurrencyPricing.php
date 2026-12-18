<?php

namespace Wsmallnews\Support\Filament\Resources\CurrencyPricing\Pages;

use Filament\Forms\Components\Select;
use Filament\Resources\Pages\ListRecords;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Wsmallnews\Support\Filament\Resources\Concerns\Pages\ForwardsResourceDataSpace;

/**
 * Lists the priceable subjects of the site; the edit page sets their currency-specific prices.
 * The concrete resource registers this page through a subclass that names it.
 */
class ListCurrencyPricing extends ListRecords
{
    use ForwardsResourceDataSpace;

    public static function getEloquentQuery(): Builder
    {
        return static::getResource()::eagerLoadSpecificPrices(parent::getEloquentQuery());
    }

    public function table(Table $table): Table
    {
        $priceable = static::getResource()::getPriceable();
        $currencies = static::getResource()::siteCurrencies();

        $table
            ->columns([
                TextColumn::make('subject')
                    ->label(__('sn-support::currency_pricing.table.subject'))
                    ->state(fn (Model $record): string => $priceable->resolveLabel($record))
                    ->searchable(false)
                    ->wrap(),
                TextColumn::make('currencies')
                    ->label(__('sn-support::currency_pricing.table.currencies'))
                    ->badge()
                    ->state(fn (Model $record): array => static::getResource()::specificCurrencies($record))
                    ->colors(['primary'])
                    ->separator(' '),
            ])
            ->filters([
                Filter::make('specific_currency')
                    ->label(__('sn-support::currency_pricing.filter.currency'))
                    ->schema([
                        Select::make('currency')
                            ->options(array_combine($currencies['enabled'], $currencies['enabled']))
                            ->placeholder(__('sn-support::currency_pricing.filter.currency_any')),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        $currency = $data['currency'] ?? null;

                        return filled($currency) ? static::getResource()::scopeWithSpecificPrices($query, (string) $currency) : $query;
                    }),
            ]);

        if (static::getResource()::pricingCurrencies() === []) {
            $table->description(__('sn-support::currency_pricing.single_currency'));
        }

        return $table;
    }
}
