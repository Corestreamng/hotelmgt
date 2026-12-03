<?php

namespace App\Policies;

use App\Domain\Dining\Models\Order;
use App\Models\User;

class OrderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('dining.view');
    }

    public function create(User $user): bool
    {
        return $user->can('dining.order');
    }

    public function update(User $user, Order $order): bool
    {
        return $user->can('dining.manage_kitchen');
    }
}
