<?php

namespace Wsmallnews\Support\Filament\Resources\ExchangeRates\Tables;

use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Support\Enums\Width;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Wsmallnews\Support\Filament\Actions\ActionComponents;
use Wsmallnews\Support\Filament\Filters\FilterComponents;

class ExchangeRatesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                static::idColumn(),
                static::sourceCurrencyColumn(),
                static::targetCurrencyColumn(),
                static::rateColumn(),
                static::isManualColumn(),
                static::providerColumn(),
                static::effectiveAtColumn(),
                static::fetchedAtColumn(),
                static::updatedAtColumn(),
            ])
            ->defaultSort('id', 'asc')
            ->searchPlaceholder(__('sn-support::exchange_rate.table.search_placeholder'))
            ->filtersFormWidth(Width::Medium)
            ->filters([
                ...FilterComponents::createUpdateRangeFilter(),
            ])
            ->recordActions([
                ...ActionComponents::recordActions([
                    EditAction::make(),
                    DeleteAction::make(),
                ]),
            ])
            ->toolbarActions([
                ...ActionComponents::toolbarActions([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateActions([
                CreateAction::make(),
            ])
            ->striped();
    }

    // ========================= Columns =========================

    protected static function idColumn(): TextColumn
    {
        return TextColumn::make('id')
            ->label('ID')
            ->sortable()
            ->alignCenter()
            ->toggleable();
    }

    protected static function sourceCurrencyColumn(): TextColumn
    {
        return TextColumn::make('source_currency')
            ->label(__('sn-support::exchange_rate.table.source_currency'))
            ->searchable()
            ->badge();
    }

    protected static function targetCurrencyColumn(): TextColumn
    {
        return TextColumn::make('target_currency')
            ->label(__('sn-support::exchange_rate.table.target_currency'))
            ->searchable()
            ->badge();
    }

    protected static function rateColumn(): TextColumn
    {
        return TextColumn::make('rate')
            ->label(__('sn-support::exchange_rate.table.rate'))
            ->formatStateUsing(fn ($record) => $record->format())
            ->copyable();
    }

    protected static function isManualColumn(): IconColumn
    {
        return IconColumn::make('is_manual')
            ->label(__('sn-support::exchange_rate.table.is_manual'))
            ->boolean()
            ->toggleable();
    }

    protected static function providerColumn(): TextColumn
    {
        return TextColumn::make('provider')
            ->label(__('sn-support::exchange_rate.table.provider'))
            ->badge()
            ->colors([
                'primary' => fn ($state): bool => $state !== 'manual',
                'gray' => fn ($state): bool => $state === 'manual',
            ]);
    }

    protected static function effectiveAtColumn(): TextColumn
    {
        return TextColumn::make('effective_at')
            ->label(__('sn-support::exchange_rate.table.effective_at'))
            ->dateTime()
            ->sortable()
            ->toggleable()
            ->placeholder('—');
    }

    protected static function fetchedAtColumn(): TextColumn
    {
        return TextColumn::make('fetched_at')
            ->label(__('sn-support::exchange_rate.table.fetched_at'))
            ->dateTime()
            ->sortable()
            // A stale pair sells at a rate nobody has checked for days; make that visible. Hand-written
            // rates are never fetched, so staleness says nothing about them.
            ->color(fn ($record): ?string => $record->is_manual ? null : ($record->isStale() ? 'danger' : null))
            ->placeholder('—');
    }

    protected static function updatedAtColumn(): TextColumn
    {
        return TextColumn::make('updated_at')
            ->label(__('sn-support::exchange_rate.table.updated_at'))
            ->sortable()
            ->toggleable()
            ->toggledHiddenByDefault();
    }
}
