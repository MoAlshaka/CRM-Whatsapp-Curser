<?php

namespace App\Actions\Orders;

use App\Models\Order;
use App\Models\Tenant;
use App\Services\Excel\ExcelService;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ExportOrdersAction
{
    public function __construct(
        private readonly ExcelService $excel,
    ) {}

    /**
     * @param  array{search?: string, status?: string, date_from?: string, date_to?: string}  $filters
     */
    public function execute(Tenant $tenant, array $filters = []): StreamedResponse
    {
        $generator = function () use ($tenant, $filters) {
            $query = Order::query()
                ->where('tenant_id', $tenant->id)
                ->with(['contact', 'creator', 'items.product'])
                ->latest('id');

            if (! empty($filters['search'])) {
                $term = trim($filters['search']);
                $query->where(function ($builder) use ($term): void {
                    $builder->where('number', 'like', "%{$term}%")
                        ->orWhereHas('contact', function ($contactQuery) use ($term): void {
                            $contactQuery->where('name', 'like', "%{$term}%")
                                ->orWhere('phone', 'like', "%{$term}%")
                                ->orWhere('normalized_phone', 'like', "%{$term}%");
                        });
                });
            }

            if (! empty($filters['status'])) {
                $query->where('status', $filters['status']);
            }

            if (! empty($filters['date_from'])) {
                $query->whereDate('created_at', '>=', $filters['date_from']);
            }

            if (! empty($filters['date_to'])) {
                $query->whereDate('created_at', '<=', $filters['date_to']);
            }

            foreach ($query->cursor() as $order) {
                $itemsSummary = $order->items->map(function ($item) {
                    $name = $item->product?->name ?? 'منتج';
                    return "{$item->quantity}x {$name}";
                })->implode(' | ');

                $statusKey = $order->status instanceof \BackedEnum ? $order->status->value : (string) $order->status;

                yield [
                    __('orders.col_number') => $order->number,
                    __('orders.col_created_at') => $order->created_at?->format('Y-m-d H:i') ?? '',
                    __('orders.col_customer_name') => $order->contact?->name ?? '',
                    __('orders.col_customer_phone') => $order->contact?->phone ?? '',
                    __('orders.col_status') => __('orders.status_'.$statusKey),
                    __('orders.items') => $itemsSummary,
                    __('orders.col_subtotal') => (float) $order->subtotal,
                    __('orders.col_discount') => (float) $order->discount_total,
                    __('orders.col_shipping') => (float) $order->shipping_total,
                    __('orders.col_tax') => (float) $order->tax_total,
                    __('orders.col_grand_total') => (float) $order->grand_total,
                    __('orders.col_currency') => $order->currency,
                    __('orders.col_created_by') => $order->creator?->name ?? '',
                ];
            }
        };

        $filename = 'orders-'.now()->format('Y-m-d-His').'.xlsx';

        return $this->excel->download($generator(), $filename);
    }
}
