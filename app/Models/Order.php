<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    protected $fillable = ['user_id', 'recipient', 'phone', 'province', 'ward', 'address', 'total', 'promotion_code', 'discount_amount', 'payment_method'];

    protected $attributes = ['status' => 'pending'];

    protected function casts(): array
    {
        return ['status' => OrderStatus::class];
    }

    public function saleMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class)->where('kind', 'sale');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function statusUpdates(): HasMany
    {
        return $this->hasMany(OrderStatusUpdate::class);
    }

    public function returnRequest(): HasOne
    {
        return $this->hasOne(OrderReturn::class);
    }

    public function shippingAddress(): string
    {
        return implode(', ', array_filter([$this->address, $this->ward, $this->province]));
    }
}
