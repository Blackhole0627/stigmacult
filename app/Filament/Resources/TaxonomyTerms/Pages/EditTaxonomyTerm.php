<?php

namespace App\Filament\Resources\TaxonomyTerms\Pages;

use App\Filament\Resources\TaxonomyTerms\TaxonomyTermResource;
use App\Filament\Support\FillsTranslations;
use Filament\Resources\Pages\EditRecord;

// No delete: items are deactivated, never deleted, so their IDs are never reused.
class EditTaxonomyTerm extends EditRecord
{
    use FillsTranslations;

    protected static string $resource = TaxonomyTermResource::class;
}
