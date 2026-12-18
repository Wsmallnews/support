<?php

namespace Wsmallnews\Support\Filament\Resources\Tags\Pages;

use Filament\Resources\Pages\CreateRecord;
use Wsmallnews\Support\Filament\Resources\Concerns\Pages\ForwardsResourceDataSpace;

class CreateTag extends CreateRecord
{
    use ForwardsResourceDataSpace;

    /**
     * Mutate the form data before creating a record.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Merge the data space declared on the resource
        $data = array_merge($data, static::getDataSpace());

        // Merge the tag type
        $data['type'] = static::getResource()::getTagType();

        return parent::mutateFormDataBeforeCreate($data);
    }
}
