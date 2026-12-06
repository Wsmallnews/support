<?php

namespace Wsmallnews\Support\Filament\Resources\ExchangeRates\Pages;

use Filament\Resources\Pages\EditRecord;
use Wsmallnews\Support\Filament\Resources\ExchangeRates\ExchangeRateResource;
use Wsmallnews\Support\Filament\Resources\ExchangeRates\RelationManagers\ExchangeRateHistoriesRelationManager;

class EditExchangeRate extends EditRecord
{
    protected static string $resource = ExchangeRateResource::class;

    public function getRelations(): array
    {
        return [
            ExchangeRateHistoriesRelationManager::class,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['source_currency'] = strtoupper((string) ($data['source_currency'] ?? ''));
        $data['target_currency'] = strtoupper((string) ($data['target_currency'] ?? ''));

        // A changed rate is always a manual rate (the model enforces it); turning the switch off
        // only hands an unchanged pair back to the next sync, which then stamps its own provider.
        if (($data['is_manual'] ?? null) === true) {
            $data['provider'] = 'manual';
        }

        return $data;
    }
}
