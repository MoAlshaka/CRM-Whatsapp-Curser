<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\Tenant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DemoProductSeeder extends Seeder
{
    public function run(): void
    {
        $tenant = Tenant::query()->where('slug', 'demo-company')->first()
            ?? Tenant::query()->first();

        if (! $tenant) {
            return;
        }

        set_tenant($tenant);

        $category = Category::query()->firstOrCreate(
            ['tenant_id' => $tenant->id, 'slug' => 'general'],
            ['name' => 'General', 'sort_order' => 1]
        );

        $products = [
            ['name' => 'Premium T-Shirt', 'sku' => 'TSH-001', 'sale_price' => 450, 'stock_quantity' => 50],
            ['name' => 'Smartphone Case', 'sku' => 'PHN-002', 'sale_price' => 120, 'stock_quantity' => 100],
            ['name' => 'Wireless Earbuds', 'sku' => 'AUD-003', 'sale_price' => 850, 'stock_quantity' => 30],
        ];

        foreach ($products as $data) {
            Product::query()->firstOrCreate(
                ['tenant_id' => $tenant->id, 'sku' => $data['sku']],
                [
                    'category_id' => $category->id,
                    'name' => $data['name'],
                    'sale_price' => $data['sale_price'],
                    'cost_price' => $data['sale_price'] * 0.6,
                    'stock_quantity' => $data['stock_quantity'],
                    'stock_enabled' => true,
                    'status' => 'active',
                ]
            );
        }
    }
}
