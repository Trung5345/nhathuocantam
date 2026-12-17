<?php

namespace App\Models;

use App\Enums\Role;
// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $attributes = ['role' => 'user'];

    public function dashboardRoute(): string
    {
        return Role::tryFrom($this->role ?? '')?->dashboard() ?? Role::User->dashboard();
    }

    public function roleLabel(): string
    {
        return Role::tryFrom($this->role ?? '')?->label() ?? 'Chưa xác định';
    }

    public function workProfilePrefix(): ?string
    {
        return match ($this->role) {
            Role::Staff->value => 'NV',
            Role::Pharmacist->value => 'DS',
            default => null,
        };
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
