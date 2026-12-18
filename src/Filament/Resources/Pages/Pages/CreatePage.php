<?php

namespace Wsmallnews\Support\Filament\Resources\Pages\Pages;

use Filament\Resources\Pages\CreateRecord;
use Wsmallnews\Support\Filament\Resources\Concerns\Pages\ForwardsResourceDataSpace;
use Wsmallnews\Support\Filament\Resources\Pages\PageResource;

class CreatePage extends CreateRecord
{
    use ForwardsResourceDataSpace;

    protected static string $resource = PageResource::class;

    /**
     * Mutate the form data before creating a record.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Merge the data space
        $data = array_merge($data, static::getDataSpace());

        return parent::mutateFormDataBeforeCreate($data);
    }
}
