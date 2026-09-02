<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Database\Seeders\DemoTenantSeeder;
use Database\Seeders\PlansSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProductTest extends TestCase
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
        set_tenant($this->owner->tenant);
    }

    public function test_products_page_renders(): void
    {
        $this->actingAs($this->owner, 'web')
            ->get('/ar/app/products')
            ->assertOk()
            ->assertSee(__('products.title', [], 'ar'), false);
    }

    public function test_can_create_product_via_livewire(): void
    {
        Livewire::actingAs($this->owner, 'web')
            ->test('app.products.index')
            ->call('openCreateForm')
            ->set('formName', 'Test Product')
            ->set('formSku', 'TST-001')
            ->set('formSalePrice', '99.50')
            ->set('formStock', '10')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('products', [
            'tenant_id' => $this->owner->tenant_id,
            'name' => 'Test Product',
            'sku' => 'TST-001',
        ]);
    }
}
