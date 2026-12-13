<?php

namespace Webkul\Protectores\Policies;

use Webkul\Security\Models\User;

class CatalogoPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view_any_product_product');
    }

    public function view(User $user): bool
    {
        return $user->can('view_product_product');
    }

    public function create(User $user): bool
    {
        return $user->can('create_product_product');
    }

    public function update(User $user): bool
    {
        return $user->can('update_product_product');
    }

    public function delete(User $user): bool
    {
        return $user->can('delete_product_product');
    }
}
