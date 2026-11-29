<?php

namespace App\Filament\Resources\TaxonomyDimensions\Pages;

use App\Filament\Resources\TaxonomyDimensions\TaxonomyDimensionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListTaxonomyDimensions extends ListRecords
{
    protected static string $resource = TaxonomyDimensionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
