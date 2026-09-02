<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\Lead;
use App\Models\Pipeline;
use App\Models\User;
use Database\Seeders\DemoContactSeeder;
use Database\Seeders\DemoLeadSeeder;
use Database\Seeders\DemoTenantSeeder;
use Database\Seeders\PlansSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeadApiTest extends TestCase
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
    }

    public function test_can_create_and_list_leads_via_api(): void
    {
        $token = $this->owner->createToken('api')->plainTextToken;
        $pipeline = Pipeline::query()->where('tenant_id', $this->owner->tenant_id)->firstOrFail();
        $stage = $pipeline->stages()->orderBy('sort_order')->firstOrFail();

        $contact = Contact::query()->create([
            'tenant_id' => $this->owner->tenant_id,
            'name' => 'API Lead Contact',
            'phone' => '01044443333',
            'normalized_phone' => '+201044443333',
            'owner_id' => $this->owner->id,
            'status' => 'active',
        ]);

        $this->withToken($token)->postJson('/api/v1/leads', [
            'contact_id' => $contact->id,
            'pipeline_id' => $pipeline->id,
            'stage_id' => $stage->id,
            'source' => 'website',
            'value' => 8000,
        ])->assertCreated();

        $this->withToken($token)
            ->getJson('/api/v1/leads?source=website')
            ->assertOk()
            ->assertJsonPath('data.0.contact.name', 'API Lead Contact');
    }

    public function test_can_change_lead_stage_via_api(): void
    {
        $token = $this->owner->createToken('api')->plainTextToken;
        $lead = Lead::query()->where('tenant_id', $this->owner->tenant_id)->firstOrFail();
        $newStage = $lead->pipeline->stages()->where('sort_order', 2)->firstOrFail();

        $this->withToken($token)
            ->postJson("/api/v1/leads/{$lead->id}/stage", ['stage_id' => $newStage->id])
            ->assertOk()
            ->assertJsonPath('data.stage_id', $newStage->id);
    }
}
