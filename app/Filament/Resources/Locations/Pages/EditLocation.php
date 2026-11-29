<?php

namespace App\Filament\Resources\Locations\Pages;

use App\Filament\Resources\Locations\LocationResource;
use App\Filament\Support\FillsTranslations;
use Filament\Resources\Pages\EditRecord;

// No delete: places are deactivated so profiles never lose their city.
class EditLocation extends EditRecord
{
    use FillsTranslations;
    use SavesLocation;

    protected static string $resource = LocationResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return $this->prepareLocationData($data, $this->getRecord());
    }
}
