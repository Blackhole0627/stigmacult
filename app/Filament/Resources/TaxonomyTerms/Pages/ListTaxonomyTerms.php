<?php

namespace App\Filament\Resources\TaxonomyTerms\Pages;

use App\Filament\Resources\TaxonomyTerms\TaxonomyTermResource;
use App\Services\BaseMestraImporter;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ListTaxonomyTerms extends ListRecords
{
    protected static string $resource = TaxonomyTermResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('import')
                ->label('Importar planilha')
                ->icon('heroicon-o-arrow-up-tray')
                ->color('gray')
                ->modalDescription('Envie uma nova versão da planilha da base mestra. Os itens são atualizados pelo UUID, nada é apagado, e as decisões de mercado feitas no painel são mantidas.')
                ->schema([
                    FileUpload::make('file')->label('Planilha (.xlsx)')->required()
                        ->disk('local')->directory('imports')
                        ->acceptedFileTypes(['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])
                        ->maxSize(20480),
                    Toggle::make('geography')->label('Atualizar também a geografia')->default(false),
                ])
                ->action(function (array $data) {
                    $path = Storage::disk('local')->path($data['file']);
                    try {
                        $importer = new BaseMestraImporter($path);
                        $importer->run([], (bool) $data['geography']);
                        $summary = collect($importer->stats)->map(fn ($v, $k) => "{$k}: {$v}")->implode(' · ');
                        Notification::make()->title('Planilha importada')->body($summary)->success()->send();
                        foreach (array_slice($importer->warnings, 0, 5) as $warning) {
                            Notification::make()->title('Aviso')->body($warning)->warning()->send();
                        }
                    } catch (Throwable $e) {
                        Notification::make()->title('A importação falhou')->body($e->getMessage())->danger()->persistent()->send();
                    } finally {
                        Storage::disk('local')->delete($data['file']);
                    }
                }),
            CreateAction::make()->label('Novo item'),
        ];
    }
}
