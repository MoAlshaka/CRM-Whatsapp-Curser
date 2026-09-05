<?php

namespace App\Listeners;

use App\Events\OrderCreated;
use App\Models\User;
use App\Notifications\NewOrderCreated;

class NotifyOrderTeamOnOrderCreated
{
    public function handle(OrderCreated $event): void
    {
        $order = $event->order;

        $recipientIds = collect([$order->assigned_to, $order->created_by])
            ->filter()
            ->unique()
            ->reject(fn (int $id) => $id === $event->actor->id)
            ->values();

        if ($recipientIds->isEmpty()) {
            $recipientIds = User::query()
                ->where('tenant_id', $order->tenant_id)
                ->where('is_tenant_owner', true)
                ->whereKeyNot($event->actor->id)
                ->pluck('id');
        }

        User::query()
            ->whereIn('id', $recipientIds)
            ->get()
            ->each(fn (User $user) => $user->notify(new NewOrderCreated($order)));
    }
}
