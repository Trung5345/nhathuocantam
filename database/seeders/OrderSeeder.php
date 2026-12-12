<?php

namespace Database\Seeders;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\Inventory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class OrderSeeder extends Seeder
{
    public function run(Inventory $inventory): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }
        $customer = User::where('email', 'user@antam.test')->where('role', 'user')->first();
        $candidate = Product::where('sku', 'like', 'OBF-%')->where('online_enabled', true)
            ->where('stock', '>=', 4)->withSellableStock()->orderBy('sku')->first();
        if (! $customer || ! $candidate?->canBuyOnline() || $candidate->sellableStock() < 4) {
            return;
        }

        foreach ([1 => OrderStatus::Completed, 2 => OrderStatus::Pending] as $number => $status) {
            $key = ['seed_key' => 'catalog-demo-order-'.$number];
            DB::transaction(function () use ($key, $candidate, $customer, $status, $number, $inventory) {
                if (Order::where($key)->exists()) {
                    return;
                }
                $product = Product::lockForUpdate()->findOrFail($candidate->id);
                $placedAt = now()->subDays(3 - $number);
                $order = Order::unguarded(fn () => Order::updateOrCreate($key, [
                    'user_id' => $customer->id, 'recipient' => 'Khách mô phỏng', 'phone' => '0900000000',
                    'province' => 'Thành phố Hồ Chí Minh', 'address' => 'Địa chỉ mô phỏng',
                    'total' => $product->price, 'status' => $status, 'created_at' => $placedAt,
                ]));
                $inventory->allocate($product, 1, $order);
                $order->items()->updateOrCreate(['product_id' => $product->id], [
                    'product_name' => $product->name, 'price' => $product->price, 'quantity' => 1,
                ]);
                $event = $order->statusUpdates()->make(['status' => $status, 'user_id' => $customer->id, 'note' => 'Đơn hàng được tạo để minh họa.']);
                $event->created_at = $placedAt;
                $event->save();
            }, 3);
        }
    }
}
