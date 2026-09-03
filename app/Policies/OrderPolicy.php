<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;
use App\Policies\Concerns\AuthorizesTenantPermissions;

class OrderPolicy
{
    use AuthorizesTenantPermissions;

    public function viewAny(User $user): bool
    {
        return $this->allows($user, 'orders.view');
    }

    public function view(User $user, Order $order): bool
    {
        return $this->allows($user, 'orders.view', $order->tenant_id);
    }

    public function create(User $user): bool
    {
        return $this->allows($user, 'orders.create');
    }

    public function update(User $user, Order $order): bool
    {
        return $this->allows($user, 'orders.update', $order->tenant_id);
    }

    public function cancel(User $user, Order $order): bool
    {
        return $this->allows($user, 'orders.cancel', $order->tenant_id);
    }
}
