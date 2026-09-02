<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DemoTenantSeeder;
use Database\Seeders\PlansSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductApiTest extends TestCase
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
    }

    public function test_can_create_and_list_products_via_api(): void
    {
        $token = $this->owner->createToken('api')->plainTextToken;

        $this->withToken($token)
            ->postJson('/api/v1/products', [
                'name' => 'API Product',
                'sku' => 'API-001',
                'sale_price' => 150,
                'stock_quantity' => 20,
            ])
            ->assertCreated()
            ->assertJsonPath('data.name', 'API Product');

        $this->withToken($token)
            ->getJson('/api/v1/products?search=API')
            ->assertOk()
            ->assertJsonPath('data.0.sku', 'API-001');
    }
}
