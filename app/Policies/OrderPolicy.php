<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('orders.view');
    }

    public function view(User $user, Order $order): bool
    {
        return $user->can('orders.view') && $order->tenant_id === $user->tenant_id;
    }

    public function create(User $user): bool
    {
        return $user->can('orders.create');
    }

    public function update(User $user, Order $order): bool
    {
        return $user->can('orders.update') && $order->tenant_id === $user->tenant_id;
    }

    public function cancel(User $user, Order $order): bool
    {
        return $user->can('orders.cancel') && $order->tenant_id === $user->tenant_id;
    }
}
