<?php

namespace App\Services\Orders;

use App\Enums\OrderStatus;
use Illuminate\Validation\ValidationException;

final class OrderStatusTransitionService
{
    /** @var array<string, array<int, OrderStatus>> */
    private const TRANSITIONS = [
        'draft' => [OrderStatus::Pending, OrderStatus::Cancelled],
        'pending' => [OrderStatus::Confirmed, OrderStatus::Cancelled],
        'confirmed' => [OrderStatus::Processing, OrderStatus::Cancelled],
        'processing' => [OrderStatus::Ready, OrderStatus::Cancelled],
        'ready' => [OrderStatus::OutForDelivery, OrderStatus::Cancelled],
        'out_for_delivery' => [OrderStatus::Delivered, OrderStatus::Cancelled],
        'delivered' => [OrderStatus::Returned],
        'cancelled' => [],
        'returned' => [],
    ];

    public function canTransition(OrderStatus $from, OrderStatus $to): bool
    {
        $allowed = self::TRANSITIONS[$from->value] ?? [];

        return in_array($to, $allowed, true);
    }

    public function assertCanTransition(OrderStatus $from, OrderStatus $to): void
    {
        if (! $this->canTransition($from, $to)) {
            throw ValidationException::withMessages([
                'status' => [__('orders.invalid_status_transition', [
                    'from' => $from->value,
                    'to' => $to->value,
                ])],
            ]);
        }
    }
}
