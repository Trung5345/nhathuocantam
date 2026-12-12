<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    protected $fillable = [
        'product_id', 'stock_batch_id', 'order_id', 'user_id', 'product_name', 'lot_number', 'kind', 'quantity', 'note',
    ];

    public function batch(): BelongsTo
    {
        return $this->belongsTo(StockBatch::class, 'stock_batch_id');
    }

    public function kindLabel(): string
    {
        return match ($this->kind) {
            'intake' => 'Nhập kho',
            'outtake' => 'Xuất kho',
            'sale' => 'Đặt hàng',
            'return' => 'Hoàn tồn từ đơn hàng',
            'adjustment' => 'Điều chỉnh tồn',
            'batch_edit' => 'Sửa thông tin lô',
        };
    }
}
