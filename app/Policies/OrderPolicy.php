<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    public function view(User $user, Order $order): bool
    {
        return in_array($user->role, [Role::Staff->value, Role::Admin->value], true)
            || ($user->role === Role::User->value && $order->user_id === $user->id);
    }

    public function process(User $user, Order $order): bool
    {
        return in_array($user->role, [Role::Staff->value, Role::Admin->value], true);
    }

    public function cancel(User $user, Order $order): bool
    {
        return $user->role === Role::User->value && $order->user_id === $user->id;
    }
}
