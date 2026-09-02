<?php

namespace Tests\Feature;

use App\Models\Lead;
use App\Models\Pipeline;
use App\Models\TenantSetting;
use App\Models\User;
use Database\Seeders\DemoContactSeeder;
use Database\Seeders\DemoLeadSeeder;
use Database\Seeders\DemoTenantSeeder;
use Database\Seeders\PlansSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class LeadTest extends TestCase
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
        ]);

        $this->owner = User::query()->where('email', 'owner@demo.local')->firstOrFail();
        set_tenant($this->owner->tenant);
        app(\Spatie\Permission\PermissionRegistrar::class)->setPermissionsTeamId($this->owner->tenant_id);
    }

    public function test_registration_creates_default_pipeline(): void
    {
        $settings = TenantSetting::query()->where('tenant_id', $this->owner->tenant_id)->firstOrFail();

        $this->assertNotNull($settings->default_pipeline_id);
        $this->assertDatabaseHas('pipelines', [
            'tenant_id' => $this->owner->tenant_id,
            'is_default' => true,
        ]);
        $this->assertGreaterThanOrEqual(5, Pipeline::query()->where('tenant_id', $this->owner->tenant_id)->first()?->stages()->count());
    }

    public function test_leads_board_renders(): void
    {
        $this->actingAs($this->owner, 'web')
            ->get('/ar/app/leads')
            ->assertOk()
            ->assertSee(__('leads.title', [], 'ar'), false);
    }

    public function test_can_filter_leads_by_source_on_board(): void
    {
        Livewire::actingAs($this->owner, 'web')
            ->test('app.leads.board')
            ->set('source', 'whatsapp')
            ->assertSee('Mohamed Hassan')
            ->assertDontSee('Sara Ahmed');
    }

    public function test_stage_change_creates_history(): void
    {
        $lead = Lead::query()->with('pipeline.stages')->where('tenant_id', $this->owner->tenant_id)->firstOrFail();
        $newStage = $lead->pipeline->stages()->where('sort_order', 2)->firstOrFail();

        Livewire::actingAs($this->owner, 'web')
            ->test('app.leads.board')
            ->call('moveLead', $lead->id, $newStage->id);

        $this->assertDatabaseHas('lead_stage_histories', [
            'lead_id' => $lead->id,
            'to_stage_id' => $newStage->id,
        ]);
    }
}
