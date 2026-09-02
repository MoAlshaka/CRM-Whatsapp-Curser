<?php

namespace Tests\Unit;

use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Services\Dashboard\PlatformDashboardService;
use App\Services\LimitEnforcerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LimitEnforcerServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_tracks_contact_usage(): void
    {
        $tenant = Tenant::query()->create(['name' => 'T', 'slug' => 't', 'status' => 'active']);
        $plan = Plan::query()->create([
            'name' => 'Test',
            'slug' => 'test',
            'contacts_limit' => 2,
            'users_limit' => 5,
            'messages_limit' => 100,
            'channels_limit' => 1,
        ]);

        Subscription::query()->create([
            'tenant_id' => $tenant->id,
            'plan_id' => $plan->id,
            'status' => 'active',
            'current_period_start' => now(),
            'current_period_end' => now()->addMonth(),
        ]);

        $service = app(LimitEnforcerService::class);

        $this->assertTrue($service->allows($tenant, 'contacts'));
        $this->assertSame(0, $service->currentUsage($tenant, 'contacts'));
    }

    public function test_platform_dashboard_counts_tenants(): void
    {
        Tenant::query()->create(['name' => 'A', 'slug' => 'a', 'status' => 'active']);
        Tenant::query()->create(['name' => 'B', 'slug' => 'b', 'status' => 'active']);

        $kpis = app(PlatformDashboardService::class)->kpis();

        $this->assertGreaterThanOrEqual(2, $kpis['total_tenants']);
    }
}
