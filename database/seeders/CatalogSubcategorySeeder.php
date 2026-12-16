<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CatalogSubcategorySeeder extends Seeder
{
    public function run(): void
    {
        $groups = [
            'Thiết bị & vật tư y tế' => [
                'Máy đo huyết áp' => ['OMRON-HEM-7180', 'OMRON-HEM-7183T1', 'OMRON-HEM-7600T'],
                'Nhiệt kế' => ['AT-004', 'OMRON-MC-246', 'OMRON-MC-720'],
                'Băng gạc & sơ cứu' => ['AT-008', 'AT-016'],
                'Khẩu trang' => ['AT-012'],
            ],
            'Vitamin & khoáng chất' => [
                'Vitamin đơn chất' => ['AT-002', 'AT-006'],
                'Canxi & khoáng chất' => ['AT-010'],
                'Vitamin tổng hợp' => ['AT-014'],
            ],
        ];

        DB::transaction(function () use ($groups) {
            foreach ($groups as $rootName => $children) {
                $root = Category::where('name', $rootName)->whereNull('parent_id')->first();
                if (! $root) {
                    continue;
                }

                foreach ($children as $name => $skus) {
                    $products = Product::where('category_id', $root->id)->whereIn('sku', $skus);
                    if (! $products->exists()) {
                        continue;
                    }

                    $child = Category::firstOrCreate(['name' => $name], ['parent_id' => $root->id]);
                    if ($child->parent_id === $root->id) {
                        $products->update(['category_id' => $child->id]);
                    }
                }
            }
        });
    }
}
