<?php

namespace Tests\Feature;

use App\Console\Commands\BackupPlatform;
use Illuminate\Support\Facades\File;
use Tests\TestCase;
use ZipArchive;

class BackupTest extends TestCase
{
    /** @var list<string> */
    private array $before = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->before = File::glob(BackupPlatform::directory().'/stigmacult-*.zip');
    }

    protected function tearDown(): void
    {
        File::delete(array_diff(File::glob(BackupPlatform::directory().'/stigmacult-*.zip'), $this->before));
        parent::tearDown();
    }

    public function test_the_backup_zip_holds_the_database(): void
    {
        $database = tempnam(sys_get_temp_dir(), 'stg');
        file_put_contents($database, 'SQLite format 3');
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => $database]);

        $this->artisan('stigmacult:backup', ['--no-files' => true])->assertSuccessful();

        $created = array_values(array_diff(File::glob(BackupPlatform::directory().'/stigmacult-*.zip'), $this->before));
        $this->assertCount(1, $created);

        $zip = new ZipArchive;
        $zip->open($created[0]);
        $this->assertSame('SQLite format 3', $zip->getFromName('database.sqlite'));
        $zip->close();
        unlink($database);
    }

    public function test_a_missing_database_fails_without_leaving_a_broken_zip(): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => '/nope/missing.sqlite']);

        $this->artisan('stigmacult:backup')->assertFailed();

        $this->assertSame($this->before, File::glob(BackupPlatform::directory().'/stigmacult-*.zip'));
    }

    public function test_unknown_pages_show_the_branded_404(): void
    {
        $this->get('/pt-br/nao-existe/mesmo/nada')->assertNotFound()->assertSee('STIGMACULT')->assertSee('Página não encontrada');
    }
}
