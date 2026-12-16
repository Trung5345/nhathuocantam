<?php

namespace Database\Seeders;

use App\Enums\ProductType;
use App\Models\Product;
use App\Models\User;
use App\Services\Inventory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ProductBatchSeeder extends Seeder
{
    private const OTC_LOOKUP_ONLY = [
        'DAV-893101112726', // Paracold Codein 15, a codeine combination.
        'DAV-599100221426', // Paxirasol has conflicting prescription classifications in product sources.
        'DAV-893100119426', // Phohitwo is listed as prescription for this registration number.
        'DAV-893100106626', // Orlislim 120 is listed as prescription for this registration number.
        'DAV-893500139026', // Bulk Phyllanthus extract.
        'DAV-893500138926', // Bulk Desmodium extract.
    ];

    public function run(Inventory $inventory): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }
        $staff = User::where('email', 'staff@antam.test')->where('role', 'staff')->first();
        if (! $staff) {
            return;
        }

        $otc = Product::where('product_type', ProductType::OTC)
            ->where('sku', 'like', 'DAV-%')
            ->whereNotIn('sku', self::OTC_LOOKUP_ONLY)
            ->where('price', '>', 0)->where('price_kind', '!=', 'missing')
            ->whereNotNull('registration_number')->whereNotNull('source_url')->whereNotNull('source_checked_on');
        $products = Product::where(function ($query) use ($otc) {
            $query->where('sku', 'like', 'OBF-%')->whereNotNull('image')->where('online_enabled', true)
                ->where('stock', 0)->whereDoesntHave('batches')
                ->orWhereIn('id', $otc->select('id'));
        })->orderBy('sku')->get();
        foreach ($products as $product) {
            DB::transaction(function () use ($inventory, $product, $staff) {
                $current = Product::lockForUpdate()->findOrFail($product->id);
                $lot = 'DEMO-'.$current->sku;
                if ($current->product_type === ProductType::OTC && ! $current->online_enabled) {
                    $current->update(['online_enabled' => true]);
                }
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
