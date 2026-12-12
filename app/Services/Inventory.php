<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use App\Models\StockBatch;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Inventory
{
    public static function today(): string
    {
        return now('Asia/Ho_Chi_Minh')->toDateString();
    }

    public function receive(Product $product, array $data, int $actor): void
    {
        DB::transaction(function () use ($product, $data, $actor) {
            $current = Product::lockForUpdate()->findOrFail($product->id);
            $lot = $current->batches()->firstOrNew(['lot_number' => $data['lot_number']]);
            if ($lot->exists && $lot->expires_on->toDateString() !== $data['expires_on']) {
                throw ValidationException::withMessages(['lot_number' => 'Số lô đã có hạn sử dụng khác.']);
            }
            $lot->expires_on = $data['expires_on'];
            $lot->quantity += $data['quantity'];
            $lot->save();
            $current->increment('stock', $data['quantity']);
            $this->record($current, $lot, 'intake', $data['quantity'], $actor, note: $data['note'] ?? null);
        }, 3);
    }

    public function issue(Product $product, array $data, int $actor): void
    {
        DB::transaction(function () use ($product, $data, $actor) {
            $current = Product::lockForUpdate()->findOrFail($product->id);
            $lot = isset($data['batch_id']) ? $current->batches()->find($data['batch_id']) : null;
            if (isset($data['batch_id']) && ! $lot) {
                throw ValidationException::withMessages(['batch_id' => 'Số lô không thuộc sản phẩm này.']);
            }
            $available = $lot?->quantity ?? $current->stock - $current->batches()->sum('quantity');
            $quantity = $data['quantity'];
            if ($quantity > $available) {
                throw ValidationException::withMessages(['quantity' => 'Tồn kho của lô được chọn không đủ.']);
            }

            $lot?->decrement('quantity', $quantity);
            $current->decrement('stock', $quantity);
            $this->record($current, $lot, 'outtake', -$quantity, $actor, note: $data['note']);
        }, 3);
    }

    public function updateLegacyStock(Product $product, int $before, int $actor): void
    {
        if ($product->stock < $product->batches()->sum('quantity')) {
            throw ValidationException::withMessages(['stock' => 'Tổng tồn không thể nhỏ hơn tồn theo lô. Hãy tạo phiếu xuất kho để giảm tồn theo lô.']);
        }

        $difference = $product->stock - $before;
        if ($difference !== 0) {
            $this->record($product, null, 'adjustment', $difference, $actor);
        }
    }

    public function correctBatch(Product $product, StockBatch $batch, array $data, int $actor): void
    {
        DB::transaction(function () use ($product, $batch, $data, $actor) {
            $current = Product::lockForUpdate()->findOrFail($product->id);
            $lot = $current->batches()->findOrFail($batch->id);
            if ($current->batches()->where('lot_number', $data['lot_number'])->whereKeyNot($lot->id)->exists()) {
                throw ValidationException::withMessages(['lot_number' => 'Số lô đã tồn tại ở sản phẩm này.']);
            }
            $previous = $lot->lot_number.' / '.$lot->expires_on->toDateString();
            $lot->fill(['lot_number' => $data['lot_number'], 'expires_on' => $data['expires_on']]);
            if ($lot->isDirty()) {
                $lot->save();
                $this->record($current, $lot, 'batch_edit', 0, $actor, note: $previous.' → '.$lot->lot_number.' / '.$data['expires_on'].' · '.$data['note']);
            }
        }, 3);
    }

    public function verifyShipment(Order $order): void
    {
        $moves = StockMovement::where('order_id', $order->id)->where('kind', 'sale')->get();
        // Lock in the same order as receiving and editing lots.
        Product::whereKey($moves->pluck('product_id')->filter()->unique()->values()->all())
            ->orderBy('id')->lockForUpdate()->get();

        if (StockBatch::whereKey($moves->pluck('stock_batch_id')->filter()->unique()->values()->all())
            ->where('expires_on', '<', self::today())->lockForUpdate()->first()) {
            throw ValidationException::withMessages(['status' => 'Đơn có lô hết hạn. Hãy hủy đơn để hoàn tồn và xử lý lô trước khi đặt lại.']);
        }
    }

    // The caller holds the product lock and commits the allocation with the order.
    public function allocate(Product $product, int $quantity, Order $order): void
    {
        $lots = $product->batches()->where('quantity', '>', 0)->orderBy('expires_on')->orderBy('id')->get();
        $legacy = $product->stock - $lots->sum('quantity');
        $today = self::today();
        $validLots = $lots->filter(fn (StockBatch $lot) => $lot->expires_on->toDateString() >= $today);
        if ($quantity > $legacy + $validLots->sum('quantity')) {
            throw ValidationException::withMessages(['cart' => $product->name.' không còn đủ tồn có thể bán.']);
        }

        $remaining = $quantity;
        foreach ($validLots as $lot) {
            if ($remaining === 0) {
                break;
            }
            $take = min($lot->quantity, $remaining);
            $lot->decrement('quantity', $take);
            $this->record($product, $lot, 'sale', -$take, $order->user_id, $order);
            $remaining -= $take;
        }
        if ($remaining > 0) {
            $this->record($product, null, 'sale', -$remaining, $order->user_id, $order);
        }
        $product->decrement('stock', $quantity);
    }

    // The caller holds the order lock and commits the stock movement with the order or return status.
    public function restore(Order $order, int $actor): void
    {
        $movements = StockMovement::where('order_id', $order->id)->where('kind', 'sale')->get();
        $products = Product::whereKey($movements->pluck('product_id')->filter()->unique()->values()->all())
            ->orderBy('id')->lockForUpdate()->get()->keyBy('id');

        foreach ($movements as $movement) {
            $product = $products->get($movement->product_id);
            if (! $product) {
                throw ValidationException::withMessages(['status' => 'Không thể hoàn tồn vì một sản phẩm đã bị xóa.']);
            }

            $quantity = -$movement->quantity;
            $lot = $movement->stock_batch_id ? $product->batches()->findOrFail($movement->stock_batch_id) : null;
            $lot?->increment('quantity', $quantity);
            $product->increment('stock', $quantity);
            $this->record($product, $lot, 'return', $quantity, $actor, $order);
        }
    }

    public function restoreSelected(Order $order, int $actor, array $quantities, array $receivedByProduct): void
    {
        $moves = $order->saleMovements()->whereKey(array_keys($quantities))->get()->keyBy('id');
        $products = Product::whereKey($moves->pluck('product_id')->filter()->unique()->values()->all())
            ->orderBy('id')->lockForUpdate()->get()->keyBy('id');

        foreach ($quantities as $moveId => $quantity) {
            $move = $moves->get($moveId);
            $product = $products->get($move?->product_id);
            $lot = $move?->stock_batch_id && $product ? $product->batches()->find($move->stock_batch_id) : null;
            if (! $lot || $lot->expires_on->toDateString() < self::today()
                || $quantity > -$move->quantity || $quantity > ($receivedByProduct[$product->id] ?? 0)) {
                throw ValidationException::withMessages(['restock_items' => 'Lô đã hết hạn, không thuộc đơn hoặc số lượng nhập lại vượt số hàng đã nhận.']);
            }

            $receivedByProduct[$product->id] -= $quantity;
            $lot->increment('quantity', $quantity);
            $product->increment('stock', $quantity);
            $this->record($product, $lot, 'return', $quantity, $actor, $order);
        }
    }

    private function record(Product $product, ?StockBatch $batch, string $kind, int $quantity, int $actor, ?Order $order = null, ?string $note = null): void
    {
        StockMovement::create([
            'product_id' => $product->id,
            'stock_batch_id' => $batch?->id,
            'order_id' => $order?->id,
            'user_id' => $actor,
            'product_name' => $product->name,
            'lot_number' => $batch?->lot_number,
            'kind' => $kind,
            'quantity' => $quantity,
            'note' => $note,
        ]);
    }
}
