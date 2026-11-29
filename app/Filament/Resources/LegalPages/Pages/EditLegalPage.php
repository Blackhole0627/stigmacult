<?php

namespace App\Filament\Resources\LegalPages\Pages;

use App\Filament\Resources\LegalPages\LegalPageResource;
use App\Filament\Support\FillsTranslations;
use Filament\Resources\Pages\EditRecord;

// No delete: the three pages are fixed, only their text changes.
class EditLegalPage extends EditRecord
{
    use FillsTranslations;

    protected static string $resource = LegalPageResource::class;
}
