<?php

namespace Tests\Feature;

use App\Models\Backup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BackupTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        config(['monitoring.backup.disk' => 'local']);
    }

    public function test_backup_run_creates_record_and_file(): void
    {
        $this->assertSame(0, Artisan::call('backup:run'));

        $backup = Backup::query()->first();
        $this->assertNotNull($backup);
        Storage::disk('local')->assertExists($backup->path);
    }

    public function test_backup_prune_removes_old_records(): void
    {
        config(['monitoring.backup.retention' => 1]);

        Artisan::call('backup:run');
        Artisan::call('backup:run');

        $this->assertSame(2, Backup::query()->count());

        Artisan::call('backup:prune');

        $this->assertSame(1, Backup::query()->count());
    }
}
