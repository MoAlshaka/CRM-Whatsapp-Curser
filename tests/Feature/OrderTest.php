<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Contact;
use App\Models\Order;
use App\Models\Product;
use App\Models\Tenant;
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

    public function test_order_show_page_shows_later_statuses_and_advances_one_step(): void
    {
        $contact = Contact::query()->firstOrFail();
        $product = Product::query()->firstOrFail();

        Livewire::actingAs($this->owner, 'web')
            ->test('app.orders.index')
            ->set('formContactId', (string) $contact->id)
            ->set('formProductId', (string) $product->id)
            ->set('formQuantity', '1')
            ->call('save')
            ->assertHasNoErrors();

        $order = Order::query()->latest('id')->firstOrFail();
        $order->update(['status' => OrderStatus::Processing]);

        $this->actingAs($this->owner, 'web')
            ->get('/ar/app/orders/'.$order->id)
            ->assertOk()
            ->assertSee($order->number, false)
            ->assertSee(__('orders.status_out_for_delivery', [], 'ar'), false)
            ->assertSee(__('orders.status_delivered', [], 'ar'), false)
            ->assertSee(__('orders.move_to', ['status' => __('orders.status_ready', [], 'ar')], 'ar'), false);

        Livewire::actingAs($this->owner, 'web')
            ->test('app.orders.show', ['order' => $order->fresh()])
            ->call('changeStatus', OrderStatus::OutForDelivery->value);

        $this->assertSame(OrderStatus::Processing, $order->fresh()->status);

        Livewire::actingAs($this->owner, 'web')
            ->test('app.orders.show', ['order' => $order->fresh()])
            ->call('changeStatus', OrderStatus::Ready->value);

        $this->assertSame(OrderStatus::Ready, $order->fresh()->status);
    }

    public function test_order_show_page_hides_other_tenant_orders(): void
    {
        $otherTenant = Tenant::query()->create([
            'name' => 'Other Co',
            'slug' => 'other-co',
            'status' => 'active',
            'onboarding_completed_at' => now(),
        ]);

        $contact = Contact::withoutGlobalScopes()->create([
            'tenant_id' => $otherTenant->id,
            'name' => 'Foreign Customer',
            'phone' => '01000000001',
            'normalized_phone' => '+201000000001',
            'status' => 'active',
        ]);

        $order = Order::withoutGlobalScopes()->create([
            'tenant_id' => $otherTenant->id,
            'contact_id' => $contact->id,
            'number' => 'ORD-OTHER',
            'status' => OrderStatus::Processing,
            'currency' => 'EGP',
            'subtotal' => 10,
            'discount_total' => 0,
            'shipping_total' => 0,
            'tax_total' => 0,
            'grand_total' => 10,
        ]);

        $this->actingAs($this->owner, 'web')
            ->get('/ar/app/orders/'.$order->id)
            ->assertNotFound();
    }
}
