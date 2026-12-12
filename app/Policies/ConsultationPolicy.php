<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Consultation;
use App\Models\User;

class ConsultationPolicy
{
    public function view(User $user, Consultation $consultation): bool
    {
        return $user->role === Role::Pharmacist->value
            || ($user->role === Role::User->value && $consultation->user_id === $user->id);
    }

    public function respond(User $user, Consultation $consultation): bool
    {
        return $user->role === Role::Pharmacist->value;
    }
}
