<?php

namespace App\Actions\Orders;

use App\Enums\OrderStatus;
use App\Events\OrderCreated;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\User;
use App\Services\Orders\OrderCalculator;
use App\Services\Orders\OrderNumberGenerator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class CreateOrderAction
{
    public function __construct(
        private readonly OrderCalculator $calculator,
        private readonly OrderNumberGenerator $numberGenerator,
    ) {}

    public function execute(array $data, User $actor): Order
    {
        return DB::transaction(function () use ($data, $actor) {
            $items = $data['items'] ?? [];

            if ($items === []) {
                throw ValidationException::withMessages([
                    'items' => [__('orders.items_required')],
                ]);
            }

            $calculationItems = [];
            $resolvedItems = [];

            foreach ($items as $index => $item) {
                $product = Product::query()->find($item['product_id'] ?? null);

                if (! $product) {
                    throw ValidationException::withMessages([
                        "items.{$index}.product_id" => [__('orders.product_not_found')],
                    ]);
                }

                $quantity = (int) ($item['quantity'] ?? 1);
                $unitPrice = (string) ($item['unit_price'] ?? $product->sale_price);
                $discount = (string) ($item['discount'] ?? 0);
                $tax = (string) ($item['tax'] ?? 0);

                $calculationItems[] = [
                    'unit_price' => $unitPrice,
                    'quantity' => $quantity,
                    'discount' => $discount,
                    'tax' => $tax,
                ];

                $resolvedItems[] = [
                    'product' => $product,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'discount' => $discount,
                    'tax' => $tax,
                    'total' => $this->calculator->lineTotal($unitPrice, $quantity, $discount, $tax),
                ];
            }

            $totals = $this->calculator->calculate(
                $calculationItems,
                $data['discount_total'] ?? 0,
                $data['shipping_total'] ?? 0,
            );

            $status = OrderStatus::tryFrom($data['status'] ?? 'draft') ?? OrderStatus::Draft;

            $order = Order::query()->create([
                'tenant_id' => $actor->tenant_id,
                'number' => $this->numberGenerator->generate($actor->tenant),
                'contact_id' => $data['contact_id'],
                'status' => $status,
                'currency' => $data['currency'] ?? 'EGP',
                'subtotal' => $totals['subtotal'],
                'discount_total' => $totals['discount_total'],
                'shipping_total' => $data['shipping_total'] ?? 0,
                'tax_total' => $totals['tax_total'],
                'grand_total' => $totals['grand_total'],
                'created_by' => $actor->id,
                'assigned_to' => $data['assigned_to'] ?? $actor->id,
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($resolvedItems as $item) {
                OrderItem::query()->create([
                    'order_id' => $order->id,
                    'product_id' => $item['product']->id,
                    'product_name' => $item['product']->name,
                    'sku' => $item['product']->sku,
                    'unit_price' => $item['unit_price'],
                    'quantity' => $item['quantity'],
                    'discount' => $item['discount'],
                    'tax' => $item['tax'],
                    'total' => $item['total'],
                ]);
            }

            OrderStatusHistory::query()->create([
                'tenant_id' => $order->tenant_id,
                'order_id' => $order->id,
                'old_status' => null,
                'new_status' => $status->value,
                'changed_by' => $actor->id,
            ]);

            $order = $order->load(['contact', 'items', 'assignee', 'creator']);

            OrderCreated::dispatch($order, $actor);

            return $order;
        });
    }
}
