<?php

namespace App\Actions\Products;

use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class UpdateProductAction
{
    public function execute(Product $product, array $data, User $actor): Product
    {
        return DB::transaction(function () use ($product, $data, $actor) {
            if (
                ! empty($data['sku'])
                && $data['sku'] !== $product->sku
                && Product::query()
                    ->where('tenant_id', $actor->tenant_id)
                    ->where('sku', $data['sku'])
                    ->where('id', '!=', $product->id)
                    ->exists()
            ) {
                throw ValidationException::withMessages([
                    'sku' => [__('products.duplicate_sku')],
                ]);
            }

            $product->fill([
                'category_id' => $data['category_id'] ?? $product->category_id,
                'name' => $data['name'] ?? $product->name,
                'sku' => $data['sku'] ?? $product->sku,
                'barcode' => $data['barcode'] ?? $product->barcode,
                'description' => $data['description'] ?? $product->description,
                'cost_price' => $data['cost_price'] ?? $product->cost_price,
                'sale_price' => $data['sale_price'] ?? $product->sale_price,
                'stock_quantity' => $data['stock_quantity'] ?? $product->stock_quantity,
                'reorder_level' => $data['reorder_level'] ?? $product->reorder_level,
                'stock_enabled' => $data['stock_enabled'] ?? $product->stock_enabled,
                'status' => $data['status'] ?? $product->status,
            ])->save();

            return $product->fresh('category');
        });
    }
}
