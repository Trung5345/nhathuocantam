<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }
        foreach (Role::cases() as $role) {
            $key = ['email' => $role->value.'@antam.test'];
            if (User::where($key)->exists()) {
                continue;
            }
            $department = match ($role) {
                Role::Staff => 'Vận hành',
                Role::Pharmacist => 'Tư vấn dược',
                default => null,
            };
            $workDetails = $department !== null ? [
                'department' => $department,
                'work_location' => 'Nhà thuốc An Tâm',
            ] : [];

            // seeders can set roles. Public registration never mass assigns role.
            User::unguarded(fn () => User::updateOrCreate($key, [
                'name' => $role->label().' An Tâm',
                'password' => 'AnTamDemo123!',
                'role' => $role->value,
            ] + $workDetails));
        }
    }
}
