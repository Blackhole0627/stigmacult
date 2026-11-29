<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\Finder\Finder;
use Throwable;
use ZipArchive;

/**
 * One zip with the database dump and every uploaded file (avatars, covers,
 * portfolio). Old zips are pruned; an optional disk keeps an off-site copy.
 */
class BackupPlatform extends Command
{
    protected $signature = 'stigmacult:backup
        {--keep= : Days to keep old backups (default from config stigmacult.backup.keep_days)}
        {--no-files : Only the database, without the uploaded images}';

    protected $description = 'Back up the database and the uploaded files into storage/app/backups';

    public static function directory(): string
    {
        return storage_path('app/backups');
    }

    public function handle(): int
    {
        File::ensureDirectoryExists(self::directory());
        $name = 'stigmacult-'.now()->format('Y-m-d-His').'.zip';
        $path = self::directory().DIRECTORY_SEPARATOR.$name;
        $dump = self::directory().DIRECTORY_SEPARATOR.'database-'.now()->format('His').'.tmp';

        try {
            $databaseEntry = $this->dumpDatabase($dump);

            $zip = new ZipArchive;
            if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException("Could not create {$path}");
            }
            $zip->addFile($dump, $databaseEntry);

            $files = 0;
            $uploads = storage_path('app/public');
            if (! $this->option('no-files') && is_dir($uploads)) {
                foreach (Finder::create()->files()->in($uploads)->ignoreDotFiles(true) as $file) {
                    $zip->addFile($file->getRealPath(), 'files/'.str_replace('\\', '/', $file->getRelativePathname()));
                    $files++;
                }
            }

            $zip->setArchiveComment('Stigmacult backup '.now()->toIso8601String().' · '.config('app.url'));
            $zip->close();
        } catch (Throwable $exception) {
            File::delete([$path]);
            $this->error('Backup failed: '.$exception->getMessage());
            report($exception);

            return self::FAILURE;
        } finally {
            File::delete([$dump]);
        }

        $size = round(filesize($path) / 1048576, 1);
        $this->info("Backup created: {$name} ({$size} MB, {$files} files)");

        $this->copyOffsite($path, $name);
        $this->prune();

        return self::SUCCESS;
    }

    /** Writes the database to $target and returns the name to use inside the zip. */
    private function dumpDatabase(string $target): string
    {
        $connection = config('database.default');
        $config = config("database.connections.{$connection}");

        if ($config['driver'] === 'sqlite') {
            $database = $config['database'];
            if (! is_file($database)) {
                throw new RuntimeException("SQLite file not found: {$database}");
            }
            File::copy($database, $target);

            return 'database.sqlite';
        }

        if (! in_array($config['driver'], ['mysql', 'mariadb'], true)) {
            throw new RuntimeException("Unsupported database driver: {$config['driver']}");
        }

        $result = Process::timeout(900)
            ->env(['MYSQL_PWD' => (string) $config['password']])
            ->run([
                'mysqldump',
                '--single-transaction',
                '--quick',
                '--routines',
                '--no-tablespaces',
                '--default-character-set=utf8mb4',
                '--host='.$config['host'],
                '--port='.$config['port'],
                '--user='.$config['username'],
                '--result-file='.$target,
                $config['database'],
            ]);

        if ($result->failed()) {
            throw new RuntimeException('mysqldump failed: '.trim($result->errorOutput()));
        }

        return 'database.sql';
    }

    private function copyOffsite(string $path, string $name): void
    {
        $disk = config('stigmacult.backup.disk');
        if (! $disk) {
            return;
        }

        try {
            $stream = fopen($path, 'rb');
            Storage::disk($disk)->writeStream('stigmacult-backups/'.$name, $stream);
            if (is_resource($stream)) {
                fclose($stream);
            }
            $this->info("Copied to disk [{$disk}].");
        } catch (Throwable $exception) {
            $this->warn("Off-site copy to [{$disk}] failed: ".$exception->getMessage());
            report($exception);
        }
    }

    private function prune(): void
    {
        $keepDays = (int) ($this->option('keep') ?? config('stigmacult.backup.keep_days', 14));
        $cutoff = now()->subDays(max(1, $keepDays))->getTimestamp();
        $removed = 0;

        foreach (File::glob(self::directory().DIRECTORY_SEPARATOR.'stigmacult-*.zip') as $file) {
            if (filemtime($file) < $cutoff) {
                File::delete($file);
                $removed++;
            }
        }

        if ($removed) {
            $this->line("Removed {$removed} old backup(s).");
        }
    }
}
