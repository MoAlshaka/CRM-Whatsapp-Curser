<?php

namespace App\Actions\Products;

use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class CreateProductAction
{
    public function execute(array $data, User $actor): Product
    {
        return DB::transaction(function () use ($data, $actor) {
            $tenantId = $actor->tenant_id;

            if (! empty($data['sku']) && Product::query()->where('tenant_id', $tenantId)->where('sku', $data['sku'])->exists()) {
                throw ValidationException::withMessages([
                    'sku' => [__('products.duplicate_sku')],
                ]);
            }

            return Product::query()->create([
                'tenant_id' => $tenantId,
                'category_id' => $data['category_id'] ?? null,
                'name' => $data['name'],
                'sku' => $data['sku'] ?? null,
                'barcode' => $data['barcode'] ?? null,
                'description' => $data['description'] ?? null,
                'cost_price' => $data['cost_price'] ?? 0,
                'sale_price' => $data['sale_price'] ?? 0,
                'stock_quantity' => $data['stock_quantity'] ?? 0,
                'reorder_level' => $data['reorder_level'] ?? 0,
                'stock_enabled' => $data['stock_enabled'] ?? true,
                'status' => $data['status'] ?? 'active',
            ])->load('category');
        });
    }
}
