<?php

namespace Wsmallnews\Support\Filament\Resources\ExchangeRates\Pages;

use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Throwable;
use Wsmallnews\Support\Features\Exchange\ExchangeRateProviderManager;
use Wsmallnews\Support\Features\Exchange\ExchangeRateSynchronizer;
use Wsmallnews\Support\Filament\Resources\ExchangeRates\ExchangeRateResource;

class ListExchangeRate extends ListRecords
{
    protected static string $resource = ExchangeRateResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('sync')
                ->label(__('sn-support::exchange_rate.actions.sync'))
                ->icon(Heroicon::OutlinedArrowPath)
                ->action(function (ExchangeRateSynchronizer $synchronizer, ExchangeRateProviderManager $providers): void {
                    try {
                        $result = $synchronizer->sync($providers->defaultName());
                    } catch (Throwable $e) {
                        Notification::make()
                            ->danger()
                            ->title(__('sn-support::exchange_rate.actions.sync_failed'))
                            ->body($e->getMessage())
                            ->send();

                        return;
                    }

                    Notification::make()
                        ->success()
                        ->title(__('sn-support::exchange_rate.actions.sync_done'))
                        ->body($result->summary())
                        ->send();
                }),
        ];
    }
}
