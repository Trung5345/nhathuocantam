<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\User;

class UserPolicy
{
    public function changeRole(User $admin, User $account): bool
    {
        return $admin->role === Role::Admin->value && ! $admin->is($account);
    }
}
