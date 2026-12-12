<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Model;

class OrderStatusUpdate extends Model
{
    protected $fillable = ['status', 'user_id', 'note'];

    protected function casts(): array
    {
        return ['status' => OrderStatus::class];
    }
}
