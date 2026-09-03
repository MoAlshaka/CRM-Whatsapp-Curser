<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\User;
use App\Policies\Concerns\AuthorizesTenantPermissions;

class ProductPolicy
{
    use AuthorizesTenantPermissions;

    public function viewAny(User $user): bool
    {
        return $this->allows($user, 'products.view');
    }

    public function view(User $user, Product $product): bool
    {
        return $this->allows($user, 'products.view', $product->tenant_id);
    }

    public function create(User $user): bool
    {
        return $this->allows($user, 'products.create');
    }

    public function update(User $user, Product $product): bool
    {
        return $this->allows($user, 'products.update', $product->tenant_id);
    }

    public function delete(User $user, Product $product): bool
    {
        return $this->allows($user, 'products.delete', $product->tenant_id);
    }
}
