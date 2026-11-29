<?php

namespace App\Filament\Pages;

use App\Console\Commands\BackupPlatform;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Daily backups (database + uploaded images). The admin can download
 * a copy or make a new one before a big change.
 */
class Backups extends Page
{
    protected string $view = 'filament.pages.backups';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;

    protected static ?string $navigationLabel = 'Backups';

    protected static ?string $title = 'Backups';

    protected static ?int $navigationSort = 101;

    /** @return list<array{name: string, size: string, date: string}> */
    public function getBackups(): array
    {
        return collect(File::glob(BackupPlatform::directory().DIRECTORY_SEPARATOR.'stigmacult-*.zip'))
            ->sortByDesc(fn (string $file) => filemtime($file))
            ->map(fn (string $file) => [
                'name' => basename($file),
                'size' => number_format(filesize($file) / 1048576, 1, ',', '.').' MB',
                'date' => date('d/m/Y H:i', filemtime($file)),
            ])
            ->values()
            ->all();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('run')->label('Fazer backup agora')->icon('heroicon-o-arrow-path')
                ->requiresConfirmation()
                ->modalDescription('Pode levar alguns minutos se houver muitas imagens.')
                ->action(function (): void {
                    $code = Artisan::call('stigmacult:backup');
                    $output = trim(Artisan::output());

                    $code === 0
                        ? Notification::make()->title('Backup criado')->body($output)->success()->send()
                        : Notification::make()->title('O backup falhou')->body($output)->danger()->send();
                }),
        ];
    }

    public function download(string $name): BinaryFileResponse
    {
        abort_unless(preg_match('/^stigmacult-[0-9-]+\.zip$/', $name) === 1, 404);
        $path = BackupPlatform::directory().DIRECTORY_SEPARATOR.$name;
        abort_unless(is_file($path), 404);

        return response()->download($path);
    }
}
