<?php

namespace App\Actions\Orders;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;

final class CancelOrderAction
{
    public function __construct(
        private readonly ChangeOrderStatusAction $changeStatus,
    ) {}

    public function execute(Order $order, User $actor, ?string $reason = null): Order
    {
        if ($order->status === OrderStatus::Cancelled) {
            return $order;
        }

        return $this->changeStatus->execute($order, OrderStatus::Cancelled, $actor, $reason);
    }
}
