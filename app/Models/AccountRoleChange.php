<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AccountRoleChange extends Model
{
    protected $fillable = [
        'actor_id', 'actor_name', 'actor_email',
        'account_id', 'account_name', 'account_email',
        'previous_role', 'new_role',
    ];
}
