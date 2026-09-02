<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\DemoContactSeeder;
use Database\Seeders\DemoProductSeeder;
use Database\Seeders\DemoTenantSeeder;
use Database\Seeders\PlansSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderApiTest extends TestCase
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
            DemoProductSeeder::class,
        ]);

        $this->owner = User::query()->where('email', 'owner@demo.local')->firstOrFail();
    }

    public function test_can_create_and_list_orders_via_api(): void
    {
        $token = $this->owner->createToken('api')->plainTextToken;
        $contact = Contact::query()->firstOrFail();
        $product = Product::query()->firstOrFail();

        $this->withToken($token)
            ->postJson('/api/v1/orders', [
                'contact_id' => $contact->id,
                'items' => [['product_id' => $product->id, 'quantity' => 1]],
            ])
            ->assertCreated()
            ->assertJsonPath('data.contact.id', $contact->id);

        $this->withToken($token)
            ->getJson('/api/v1/orders')
            ->assertOk()
            ->assertJsonPath('data.0.number', 'ORD-000001');
    }

    public function test_can_change_order_status_via_api(): void
    {
        $token = $this->owner->createToken('api')->plainTextToken;
        $contact = Contact::query()->firstOrFail();
        $product = Product::query()->firstOrFail();

        $orderId = $this->withToken($token)
            ->postJson('/api/v1/orders', [
                'contact_id' => $contact->id,
                'status' => 'pending',
                'items' => [['product_id' => $product->id, 'quantity' => 1]],
            ])
            ->json('data.id');

        $this->withToken($token)
            ->postJson("/api/v1/orders/{$orderId}/status", ['status' => 'confirmed'])
            ->assertOk()
            ->assertJsonPath('data.status', 'confirmed');
    }
}
