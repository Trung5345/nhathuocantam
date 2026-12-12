<?php

namespace App\Enums;

enum ProductType: string
{
    case Demo = 'demo';
    case NonDrug = 'non_drug';
    case OTC = 'otc';
    case Prescription = 'prescription';
    case Unverified = 'unverified';

    public function label(): string
    {
        return match ($this) {
            self::Demo => 'Sản phẩm mô phỏng',
            self::NonDrug => 'Sản phẩm ngoài nhóm thuốc',
            self::OTC => 'Thuốc không kê đơn',
            self::Prescription => 'Thuốc kê đơn',
            self::Unverified => 'Phân loại cần xác minh',
        };
    }
}
