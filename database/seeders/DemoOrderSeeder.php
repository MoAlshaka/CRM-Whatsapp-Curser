<?php

namespace Database\Seeders;

use App\Actions\Orders\ChangeOrderStatusAction;
use App\Actions\Orders\CreateOrderAction;
use App\Enums\OrderStatus;
use App\Models\Contact;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoOrderSeeder extends Seeder
{
    public function run(): void
    {
        $tenant = Tenant::query()->where('slug', 'demo-company')->first()
            ?? Tenant::query()->first();

        if (! $tenant) {
            return;
        }

        set_tenant($tenant);

        $owner = User::query()->where('tenant_id', $tenant->id)->where('is_tenant_owner', true)->first();
        $contact = Contact::query()->where('tenant_id', $tenant->id)->first();
        $product = Product::query()->where('tenant_id', $tenant->id)->first();

        if (! $owner || ! $contact || ! $product) {
            return;
        }

        $createAction = app(CreateOrderAction::class);
        $changeAction = app(ChangeOrderStatusAction::class);

        $order = $createAction->execute([
            'contact_id' => $contact->id,
            'status' => 'pending',
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
        ], $owner);

        $changeAction->execute($order, OrderStatus::Confirmed, $owner);
    }
}
