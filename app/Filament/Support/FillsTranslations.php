<?php

namespace App\Filament\Support;

/**
 * Edit pages: load every language of translatable attributes into the form
 * (by default the model only returns the current language).
 */
trait FillsTranslations
{
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $record = $this->getRecord();
        foreach ($record->getTranslatableAttributes() as $attribute) {
            $data[$attribute] = $record->getTranslations($attribute);
        }

        return $data;
    }
}
