<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }

        $this->call(DemoAccountSeeder::class);

        $catalog = [
            ['Thuốc không kê đơn', 'medicine', [
                ['Viên ngậm thảo mộc', 35000, 'Hộp'],
                ['Dung dịch nước muối sinh lý', 18000, 'Chai'],
                ['Gel bôi ngoài da lô hội', 42000, 'Tuýp'],
                ['Thuốc mẫu Paracetamol', 24000, 'Hộp'],
            ]],
            ['Vitamin & khoáng chất', 'vitamins', [
                ['Vitamin C Daily', 125000, 'Lọ'],
                ['Vitamin D3 Daily', 169000, 'Lọ'],
                ['Canxi Daily', 139000, 'Lọ'],
                ['Vitamin tổng hợp Daily', 189000, 'Lọ'],
            ]],
            ['Chăm sóc cá nhân', 'skincare', [
                ['Sữa rửa mặt dịu nhẹ', 98000, 'Tuýp'],
                ['Kem dưỡng ẩm lô hội', 119000, 'Tuýp'],
                ['Gel rửa tay làm sạch', 48000, 'Chai'],
                ['Kem chống nắng Daily', 159000, 'Tuýp'],
            ]],
            ['Thiết bị & vật tư y tế', 'first-aid', [
                ['Nhiệt kế điện tử', 109000, 'Cái'],
                ['Băng gạc vô trùng', 24000, 'Hộp'],
                ['Khẩu trang 4 lớp', 39000, 'Hộp'],
                ['Bộ sơ cứu gia đình', 189000, 'Bộ'],
            ]],
        ];

        $categories = [];
        foreach ($catalog as [$name, $image, $products]) {
            $categories[$image] = Category::firstOrCreate(['name' => $name], ['description' => 'Danh mục sản phẩm mẫu.']);
        }

        for ($index = 0; $index < 4; $index++) {
            foreach ($catalog as $position => [$name, $image, $products]) {
                [$product, $price, $unit] = $products[$index];
                $sku = sprintf('AT-%03d', $index * count($catalog) + $position + 1);

                Product::firstOrCreate(['sku' => $sku], [
                    'category_id' => $categories[$image]->id,
                    'name' => $product,
                    'price' => $price,
                    'unit' => $unit,
                    'stock' => $sku === 'AT-010' ? 0 : 20 + $index * 8,
                    'description' => 'Sản phẩm minh họa dùng trong đồ án. Hình ảnh và giá bán là dữ liệu mô phỏng.',
                    'image' => 'demo/'.$image,
                ]);
            }
        }

        if (app()->environment('local')) {
            $this->call(CatalogSeeder::class);
            $this->call(StorefrontSeeder::class);
        }
    }
}
