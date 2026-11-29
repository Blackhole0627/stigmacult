<?php

namespace App\Console\Commands;

use App\Services\BaseMestraImporter;
use Illuminate\Console\Command;
use Throwable;

class ImportBaseMestra extends Command
{
    protected $signature = 'stigmacult:import-base
        {path=docs/STIGMACULT_Base_Mestra_V5_5_versofinal.xlsx : Path to the master base spreadsheet}
        {--open= : Comma separated country codes whose market opens on first import, e.g. BR,PT}
        {--no-geography : Import only the taxonomy, aliases and slugs}';

    protected $description = 'Import (or update) the master base: taxonomy, aliases, slugs and geography';

    public function handle(): int
    {
        $path = $this->argument('path');
        $path = is_file($path) ? $path : base_path($path);
        $open = array_filter(explode(',', (string) $this->option('open')));

        $this->info("Importing {$path} ...");

        try {
            $importer = new BaseMestraImporter($path);
            $importer->run($open, ! $this->option('no-geography'));
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->table(['Item', 'Count'], collect($importer->stats)->map(fn ($v, $k) => [$k, $v])->values());
        foreach ($importer->warnings as $warning) {
            $this->warn($warning);
        }

        return self::SUCCESS;
    }
}
