<?php

namespace App\Filament\Resources\TaxonomyDimensions\Pages;

use App\Filament\Resources\TaxonomyDimensions\TaxonomyDimensionResource;
use App\Filament\Support\FillsTranslations;
use Filament\Resources\Pages\EditRecord;

class EditTaxonomyDimension extends EditRecord
{
    use FillsTranslations;

    protected static string $resource = TaxonomyDimensionResource::class;
}
