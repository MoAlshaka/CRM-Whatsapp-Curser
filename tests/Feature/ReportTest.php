<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DemoLeadSeeder;
use Database\Seeders\DemoOrderSeeder;
use Database\Seeders\DemoTenantSeeder;
use Database\Seeders\PlansSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportTest extends TestCase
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
            DemoLeadSeeder::class,
            DemoOrderSeeder::class,
        ]);

        $this->owner = User::query()->where('email', 'owner@demo.local')->firstOrFail();
    }

    public function test_reports_page_renders_for_owner(): void
    {
        $this->actingAs($this->owner, 'web')
            ->get('/ar/app/reports')
            ->assertOk()
            ->assertSee(__('reports.title', [], 'ar'), false)
            ->assertSee(__('reports.orders_by_status', [], 'ar'), false);
    }

    public function test_reports_page_shows_summary_sections(): void
    {
        $this->actingAs($this->owner, 'web')
            ->get('/ar/app/reports')
            ->assertOk()
            ->assertSee(__('reports.leads_by_stage', [], 'ar'), false)
            ->assertSee(__('reports.top_agents', [], 'ar'), false);
    }
}
