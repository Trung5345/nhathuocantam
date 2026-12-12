<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\User;
use App\Services\Inventory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ProductBatchSeeder extends Seeder
{
    public function run(Inventory $inventory): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }
        $staff = User::where('email', 'staff@antam.test')->where('role', 'staff')->first();
        if (! $staff) {
            return;
        }

        $products = Product::where('sku', 'like', 'OBF-%')->whereNotNull('image')->where('online_enabled', true)
            ->where('stock', 0)->whereDoesntHave('batches')->orderBy('sku')->get();
        foreach ($products as $product) {
            DB::transaction(function () use ($inventory, $product, $staff) {
                $current = Product::lockForUpdate()->findOrFail($product->id);
                $lot = 'DEMO-'.$current->sku;
                if ($current->stock === 0 && ! $current->batches()->exists()) {
                    $inventory->receive($current, [
                        'lot_number' => $lot,
                        'expires_on' => now('Asia/Ho_Chi_Minh')->addMonths(8)->toDateString(),
                        'quantity' => 24,
                        'note' => 'Lô, ngày hạn dùng và số lượng mô phỏng cho đồ án.',
                    ], $staff->id);
                }
            }, 3);
        }
    }
}
