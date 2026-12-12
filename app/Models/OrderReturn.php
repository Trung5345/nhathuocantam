<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderReturn extends Model
{
    protected $fillable = ['reason', 'status', 'handled_by', 'resolution'];

    protected function casts(): array
    {
        return ['requested_items' => 'array', 'received_items' => 'array'];
    }

    public function refundLimit(): int
    {
        if ($this->received_items === null) {
            return (int) $this->order->total;
        }

        $items = $this->order->items;
        $gross = $items->sum(fn (OrderItem $item) => $item->price * $item->quantity);
        $returned = $items->sum(fn (OrderItem $item) => $item->price * ($this->received_items[$item->id] ?? 0));

        if ($returned <= 0 || $gross <= 0) {
            return 0;
        }

        $total = (int) $this->order->total;
        if ($gross === $returned) {
            return $total;
        }

        return $total <= intdiv(PHP_INT_MAX, $returned)
            ? intdiv($total * $returned, $gross)
            : (int) floor($total * ($returned / $gross));
    }

    public const STATUS_LABELS = [
        'pending' => 'Chờ xử lý',
        'approved' => 'Đã chấp nhận',
        'rejected' => 'Đã từ chối',
        'received' => 'Đã nhận hàng',
        'refunded' => 'Đã ghi nhận hoàn tiền',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status];
    }
}
