<?php

namespace Tests\Feature;

use App\Actions\Leads\AssignLeadAction;
use App\Actions\Leads\CreateLeadAction;
use App\Actions\Orders\CreateOrderAction;
use App\Models\Contact;
use App\Models\Lead;
use App\Models\Pipeline;
use App\Models\Product;
use App\Models\Task;
use App\Models\User;
use App\Notifications\NewLeadAssigned;
use App\Notifications\NewOrderCreated;
use Database\Seeders\DemoTenantSeeder;
use Database\Seeders\PlansSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class DomainAutomationTest extends TestCase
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
        ]);

        $this->owner = User::query()->where('email', 'owner@demo.local')->firstOrFail();
        $this->actingAs($this->owner, 'web');
        app(\Spatie\Permission\PermissionRegistrar::class)->setPermissionsTeamId($this->owner->tenant_id);
    }

    public function test_creating_lead_creates_follow_up_task(): void
    {
        $contact = Contact::query()->create([
            'tenant_id' => $this->owner->tenant_id,
            'name' => 'Automation Contact',
            'phone' => '01000000001',
            'normalized_phone' => '+201000000001',
            'owner_id' => $this->owner->id,
            'status' => 'active',
            'source' => 'manual',
        ]);

        $pipeline = Pipeline::query()->where('tenant_id', $this->owner->tenant_id)->firstOrFail();
        $stage = $pipeline->stages()->orderBy('sort_order')->firstOrFail();

        $lead = app(CreateLeadAction::class)->execute([
            'contact_id' => $contact->id,
            'pipeline_id' => $pipeline->id,
            'stage_id' => $stage->id,
            'source' => 'manual',
            'value' => 100,
        ], $this->owner);

        $this->assertDatabaseHas('tasks', [
            'tenant_id' => $this->owner->tenant_id,
            'taskable_type' => Lead::class,
            'taskable_id' => $lead->id,
            'status' => 'pending',
        ]);

        $this->assertTrue(Task::query()->where('taskable_id', $lead->id)->exists());
    }

    public function test_assigning_lead_notifies_new_owner(): void
    {
        Notification::fake();

        $agent = User::factory()->create([
            'tenant_id' => $this->owner->tenant_id,
            'email' => 'agent@demo.local',
            'is_tenant_owner' => false,
            'email_verified_at' => now(),
        ]);

        $contact = Contact::query()->create([
            'tenant_id' => $this->owner->tenant_id,
            'name' => 'Notify Contact',
            'phone' => '01000000002',
            'normalized_phone' => '+201000000002',
            'owner_id' => $this->owner->id,
            'status' => 'active',
            'source' => 'manual',
        ]);

        $pipeline = Pipeline::query()->where('tenant_id', $this->owner->tenant_id)->firstOrFail();
        $stage = $pipeline->stages()->orderBy('sort_order')->firstOrFail();

        $lead = app(CreateLeadAction::class)->execute([
            'contact_id' => $contact->id,
            'pipeline_id' => $pipeline->id,
            'stage_id' => $stage->id,
        ], $this->owner);

        app(AssignLeadAction::class)->execute($lead, $agent->id, $this->owner);

        Notification::assertSentTo($agent, NewLeadAssigned::class);
    }

    public function test_creating_order_notifies_assignee(): void
    {
        Notification::fake();

        $agent = User::factory()->create([
            'tenant_id' => $this->owner->tenant_id,
            'email' => 'order-agent@demo.local',
            'is_tenant_owner' => false,
            'email_verified_at' => now(),
        ]);

        $contact = Contact::query()->create([
            'tenant_id' => $this->owner->tenant_id,
            'name' => 'Order Contact',
            'phone' => '01000000003',
            'normalized_phone' => '+201000000003',
            'owner_id' => $this->owner->id,
            'status' => 'active',
            'source' => 'manual',
        ]);

        $product = Product::query()->create([
            'tenant_id' => $this->owner->tenant_id,
            'name' => 'Widget',
            'sku' => 'WDG-1',
            'sale_price' => 50,
            'cost_price' => 20,
            'stock_quantity' => 10,
            'reorder_level' => 2,
            'stock_enabled' => true,
            'status' => 'active',
        ]);

        app(CreateOrderAction::class)->execute([
            'contact_id' => $contact->id,
            'assigned_to' => $agent->id,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1],
            ],
        ], $this->owner);

        Notification::assertSentTo($agent, NewOrderCreated::class);
    }
}
