<?php

namespace App\Actions\Orders;

use App\Enums\OrderStatus;
use App\Events\OrderStatusChanged;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\User;
use App\Services\Orders\InventoryService;
use App\Services\Orders\OrderStatusTransitionService;
use Illuminate\Support\Facades\DB;

final class ChangeOrderStatusAction
{
    public function __construct(
        private readonly OrderStatusTransitionService $transitions,
        private readonly InventoryService $inventory,
    ) {}

    public function execute(Order $order, OrderStatus $newStatus, User $actor, ?string $reason = null): Order
    {
        return DB::transaction(function () use ($order, $newStatus, $actor, $reason) {
            $oldStatus = $order->status;

            $this->transitions->assertCanTransition($oldStatus, $newStatus);

            if ($newStatus === OrderStatus::Confirmed) {
                $this->inventory->reserveForOrder($order->load('items'));
            }

            if ($newStatus === OrderStatus::Cancelled && in_array($oldStatus, [
                OrderStatus::Confirmed,
                OrderStatus::Processing,
                OrderStatus::Ready,
                OrderStatus::OutForDelivery,
            ], true)) {
                $this->inventory->releaseForOrder($order->load('items'));
            }

            $order->forceFill(['status' => $newStatus])->save();

            OrderStatusHistory::query()->create([
                'tenant_id' => $order->tenant_id,
                'order_id' => $order->id,
                'old_status' => $oldStatus->value,
                'new_status' => $newStatus->value,
                'changed_by' => $actor->id,
                'reason' => $reason,
            ]);

            $order = $order->fresh(['contact', 'items', 'assignee', 'creator']);

            OrderStatusChanged::dispatch($order, $actor, $oldStatus, $newStatus);

            return $order;
        });
    }
}
