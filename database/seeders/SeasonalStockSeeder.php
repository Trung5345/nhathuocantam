<?php

namespace Database\Seeders;

use App\Enums\ProductType;
use App\Models\Product;
use App\Models\User;
use App\Services\Inventory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SeasonalStockSeeder extends Seeder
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

        $skus = collect(config('health-articles.seasonal-products'))->flatten()->unique();
        $ids = Product::visibleInCatalog()->whereIn('sku', $skus)
            ->whereIn('product_type', [ProductType::Demo, ProductType::NonDrug])->pluck('id');

        foreach ($ids as $id) {
            DB::transaction(function () use ($id, $inventory, $staff) {
                $product = Product::lockForUpdate()->findOrFail($id);
                $product->loadSellableStock();

                if ($product->product_type === ProductType::NonDrug) {
                    $product->online_enabled = true;
                }
                if (! $product->canBuyOnline()) {
                    return;
                }
                if ($product->isDirty('online_enabled')) {
                    $product->save();
                }
                if ($product->sellableStock() > 0) {
                    return;
                }

                $inventory->receive($product, [
                    'lot_number' => 'DEMO-'.Str::ulid(),
                    'expires_on' => now('Asia/Ho_Chi_Minh')->addMonths(8)->toDateString(),
                    'quantity' => 24,
                    'note' => 'Nhập hàng mô phỏng cho các sản phẩm liên quan trong Góc sức khỏe.',
                ], $staff->id);
            }, 3);
        }
    }
}
