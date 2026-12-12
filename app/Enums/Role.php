<?php

namespace App\Enums;

enum Role: string
{
    case Admin = 'admin';
    case User = 'user';
    case Pharmacist = 'pharmacist';
    case Staff = 'staff';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Quản trị viên',
            self::User => 'Khách hàng',
            self::Pharmacist => 'Dược sĩ',
            self::Staff => 'Nhân viên',
        };
    }

    public function dashboard(): string
    {
        return $this->value.'.dashboard';
    }
}
