<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Legacy = 'legacy';
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Shipping = 'shipping';
    case DeliveryFailed = 'delivery_failed';
    case ReturnedWarehouse = 'returned_warehouse';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Legacy => 'Đơn trước nâng cấp',
            self::Pending => 'Chờ xác nhận',
            self::Confirmed => 'Đã xác nhận',
            self::Shipping => 'Đang giao',
            self::DeliveryFailed => 'Giao thất bại',
            self::ReturnedWarehouse => 'Kho đã nhận lại hàng',
            self::Completed => 'Hoàn tất',
            self::Cancelled => 'Đã hủy',
        };
    }

    public function next(): array
    {
        return match ($this) {
            self::Pending => [self::Confirmed, self::Cancelled],
            self::Confirmed => [self::Shipping, self::Cancelled],
            self::Shipping => [self::Completed, self::DeliveryFailed],
            self::DeliveryFailed => [self::ReturnedWarehouse],
            default => [],
        };
    }

    public static function activeValues(): array
    {
        return [self::Pending->value, self::Confirmed->value, self::Shipping->value, self::DeliveryFailed->value];
    }
}
