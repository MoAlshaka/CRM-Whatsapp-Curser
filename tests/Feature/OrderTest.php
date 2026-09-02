<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Contact;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\DemoContactSeeder;
use Database\Seeders\DemoProductSeeder;
use Database\Seeders\DemoTenantSeeder;
use Database\Seeders\PlansSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class OrderTest extends TestCase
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
        set_tenant($this->owner->tenant);
    }

    public function test_orders_page_renders(): void
    {
        $this->actingAs($this->owner, 'web')
            ->get('/ar/app/orders')
            ->assertOk()
            ->assertSee(__('orders.title', [], 'ar'), false);
    }

    public function test_can_create_order_via_livewire(): void
    {
        $contact = Contact::query()->firstOrFail();
        $product = Product::query()->firstOrFail();

        Livewire::actingAs($this->owner, 'web')
            ->test('app.orders.index')
            ->call('openCreateForm')
            ->set('formContactId', (string) $contact->id)
            ->set('formProductId', (string) $product->id)
            ->set('formQuantity', '2')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('orders', [
            'tenant_id' => $this->owner->tenant_id,
            'contact_id' => $contact->id,
            'status' => 'pending',
        ]);
    }

    public function test_confirming_order_reduces_stock(): void
    {
        $contact = Contact::query()->firstOrFail();
        $product = Product::query()->firstOrFail();
        $initialStock = $product->stock_quantity;

        Livewire::actingAs($this->owner, 'web')
            ->test('app.orders.index')
            ->set('formContactId', (string) $contact->id)
            ->set('formProductId', (string) $product->id)
            ->set('formQuantity', '2')
            ->call('save');

        $order = Order::query()->latest('id')->firstOrFail();

        Livewire::actingAs($this->owner, 'web')
            ->test('app.orders.index')
            ->call('changeStatus', $order->id, OrderStatus::Confirmed->value);

        $product->refresh();
        $this->assertSame($initialStock - 2, $product->stock_quantity);
    }
}
