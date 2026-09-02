<?php

namespace App\Services\Orders;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class InventoryService
{
    public function reserveForOrder(Order $order): void
    {
        foreach ($order->items as $item) {
            if (! $item->product_id) {
                continue;
            }

            $product = Product::query()->lockForUpdate()->find($item->product_id);

            if (! $product || ! $product->stock_enabled) {
                continue;
            }

            if ($product->stock_quantity < $item->quantity) {
                throw ValidationException::withMessages([
                    'items' => [__('orders.insufficient_stock', ['product' => $product->name])],
                ]);
            }

            $product->decrement('stock_quantity', $item->quantity);
        }
    }

    public function releaseForOrder(Order $order): void
    {
        DB::transaction(function () use ($order): void {
            foreach ($order->items as $item) {
                if (! $item->product_id) {
                    continue;
                }

                $product = Product::query()->lockForUpdate()->find($item->product_id);

                if (! $product || ! $product->stock_enabled) {
                    continue;
                }

                $product->increment('stock_quantity', $item->quantity);
            }
        });
    }
}
