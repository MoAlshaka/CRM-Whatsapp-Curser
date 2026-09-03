<?php

namespace Tests\Feature;

use App\Services\Monitoring\BackupService;
use App\Services\Monitoring\SystemHealthService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SystemHealthTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_snapshot_reports_core_checks(): void
    {
        Storage::fake('local');
        config(['monitoring.backup.disk' => 'local']);

        app(BackupService::class)->run();

        $health = app(SystemHealthService::class)->snapshot();

        $this->assertTrue($health['database']);
        $this->assertTrue($health['cache']);
        $this->assertFalse($health['backup_stale']);
        $this->assertNotNull($health['last_backup_human']);
    }
}
