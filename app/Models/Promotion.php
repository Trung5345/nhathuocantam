<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Promotion extends Model
{
    protected $fillable = ['code', 'name', 'discount_percent', 'starts_on', 'ends_on', 'enabled'];

    protected function casts(): array
    {
        return ['enabled' => 'boolean', 'starts_on' => 'date', 'ends_on' => 'date'];
    }

    public static function normalizeCode(string $code): string
    {
        return Str::upper(trim($code));
    }

    public function scopeActive(Builder $query): Builder
    {
        $today = now('Asia/Ho_Chi_Minh')->toDateString();

        return $query->where('enabled', true)->whereDate('starts_on', '<=', $today)->whereDate('ends_on', '>=', $today);
    }

    public function discountFor(int $subtotal): int
    {
        return intdiv($subtotal * $this->discount_percent, 100);
    }
}
