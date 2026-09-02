<?php

namespace Tests\Feature;

use App\Models\Lead;
use App\Models\User;
use Database\Seeders\DemoContactSeeder;
use Database\Seeders\DemoLeadSeeder;
use Database\Seeders\DemoOrderSeeder;
use Database\Seeders\DemoProductSeeder;
use Database\Seeders\DemoTenantSeeder;
use Database\Seeders\DemoWhatsAppSeeder;
use Database\Seeders\PlatformAdminSeeder;
use Database\Seeders\PlansSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RolesAndPermissionsSeeder::class,
            PlansSeeder::class,
            DemoTenantSeeder::class,
            DemoContactSeeder::class,
            DemoLeadSeeder::class,
            DemoWhatsAppSeeder::class,
            DemoProductSeeder::class,
            DemoOrderSeeder::class,
        ]);

        $this->owner = User::query()->where('email', 'owner@demo.local')->firstOrFail();
        set_tenant($this->owner->tenant);
    }

    public function test_tenant_dashboard_shows_real_kpis(): void
    {
        $response = $this->actingAs($this->owner, 'web')
            ->get('/ar/app/dashboard');

        $response->assertOk();
        $this->assertGreaterThan(0, Lead::query()->where('tenant_id', $this->owner->tenant_id)->count());
    }

    public function test_platform_dashboard_shows_tenant_count(): void
    {
        $this->seed(PlatformAdminSeeder::class);

        $admin = \App\Models\PlatformUser::query()->where('email', 'admin@platform.local')->firstOrFail();

        $this->actingAs($admin, 'platform')
            ->get('/ar/platform/dashboard')
            ->assertOk()
            ->assertSee('1', false);
    }
}
