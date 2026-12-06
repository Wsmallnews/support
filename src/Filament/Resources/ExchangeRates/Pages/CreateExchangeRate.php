<?php

namespace Wsmallnews\Support\Filament\Resources\ExchangeRates\Pages;

use Filament\Resources\Pages\CreateRecord;
use Wsmallnews\Support\Filament\Resources\ExchangeRates\ExchangeRateResource;

class CreateExchangeRate extends CreateRecord
{
    protected static string $resource = ExchangeRateResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['source_currency'] = strtoupper((string) ($data['source_currency'] ?? ''));
        $data['target_currency'] = strtoupper((string) ($data['target_currency'] ?? ''));

        // Created in the panel means created by hand.
        $data['provider'] = 'manual';
        $data['is_manual'] = true;

        return $data;
    }
}
