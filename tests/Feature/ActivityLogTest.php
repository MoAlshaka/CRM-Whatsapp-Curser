<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\PlatformUser;
use App\Models\Tenant;
use Database\Seeders\DemoTenantSeeder;
use Database\Seeders\PlansSeeder;
use Database\Seeders\PlatformAdminSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ActivityLogTest extends TestCase
{
    use RefreshDatabase;

    private PlatformUser $admin;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RolesAndPermissionsSeeder::class,
            PlansSeeder::class,
            DemoTenantSeeder::class,
            PlatformAdminSeeder::class,
        ]);

        $this->admin = PlatformUser::query()->where('email', 'admin@platform.local')->firstOrFail();
        $this->tenant = Tenant::query()->firstOrFail();
    }

    public function test_tenant_suspend_creates_activity_log(): void
    {
        $this->actingAs($this->admin, 'platform');

        Livewire::test('platform.tenants.index')
            ->call('updateStatus', $this->tenant->id, 'suspended');

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'tenant.status_changed',
            'tenant_id' => $this->tenant->id,
            'subject_type' => Tenant::class,
            'subject_id' => $this->tenant->id,
        ]);

        $log = ActivityLog::query()->where('action', 'tenant.status_changed')->first();
        $this->assertSame('suspended', $log->properties['status'] ?? null);
    }
}
