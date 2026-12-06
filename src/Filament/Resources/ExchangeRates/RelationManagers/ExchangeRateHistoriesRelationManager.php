<?php

namespace Wsmallnews\Support\Filament\Resources\ExchangeRates\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/** Every value the pair has held; rows are written by the model and never edited. */
class ExchangeRateHistoriesRelationManager extends RelationManager
{
    protected static string $relationship = 'histories';

    public function isReadOnly(): bool
    {
        return true;
    }

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('sn-support::exchange_rate.histories.title');
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('rate')
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('rate')
                    ->label(__('sn-support::exchange_rate.histories.rate'))
                    ->formatStateUsing(fn ($record) => "1 {$record->source_currency} = {$record->rate} {$record->target_currency}")
                    ->copyable(),
                TextColumn::make('provider')
                    ->label(__('sn-support::exchange_rate.histories.provider'))
                    ->badge(),
                TextColumn::make('effective_at')
                    ->label(__('sn-support::exchange_rate.histories.effective_at'))
                    ->dateTime()
                    ->placeholder('—'),
                TextColumn::make('fetched_at')
                    ->label(__('sn-support::exchange_rate.histories.fetched_at'))
                    ->dateTime()
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('created_at')
                    ->label(__('sn-support::exchange_rate.histories.created_at'))
                    ->dateTime(),
            ]);
    }
}
