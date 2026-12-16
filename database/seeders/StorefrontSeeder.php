<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\Promotion;
use Illuminate\Database\Seeder;

class StorefrontSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(CatalogSubcategorySeeder::class);

        $roots = [
            'Thuốc' => ['Thuốc không kê đơn', 'Thuốc kê đơn'],
            'Chăm sóc cá nhân' => ['Chăm sóc da', 'Chăm sóc tóc', 'Chăm sóc cơ thể', 'Chăm sóc răng miệng', 'Chống nắng'],
        ];
        foreach ($roots as $parent => $children) {
            $root = Category::firstOrCreate(['name' => $parent]);
            Category::whereNull('parent_id')->whereIn('name', $children)->update(['parent_id' => $root->id]);
        }

        if (app()->environment('local')) {
            Promotion::firstOrCreate(['code' => 'ANTAMDEMO'], [
                'name' => 'Ưu đãi An Tâm (demo)', 'discount_percent' => 10,
                'starts_on' => today('Asia/Ho_Chi_Minh'), 'ends_on' => today('Asia/Ho_Chi_Minh')->addDays(30), 'enabled' => true,
            ]);
            foreach (Product::where('sku', 'like', 'OBF-%')->where('price_kind', 'simulated')
                ->where('stock', '>', 0)->orderBy('sku')->limit(4)->get() as $product) {
                if ($product->sale_units === null && $product->compare_at_price === null) {
                    $product->update(['sale_units' => ['Bộ 2 sản phẩm' => 2], 'compare_at_price' => $product->price + 10000]);
                }
            }
        }

        foreach ([
            ['DAV-594100221526', 'Hô hấp', 'https://www.anm.ro/_/_RCP/RCP_12440_25.09.19.pdf#page=1'],
            ['DAV-893200139726', 'Hô hấp', 'https://meracinemfg.com/product/siro-ho-ivylix/'],
            ['DAV-893100122626', 'Tiêu hóa', 'https://alphavista.vn/tra-cuu/nhom-thuoc/a06ad'],
            ['DAV-885100188426', 'Da liễu', 'https://alphavista.vn/tra-cuu/sdk/885100188426'],
            ['DAV-800100183626', 'Cơ xương khớp', 'https://www.efda.gov.et/wp-content/uploads/2023/07/Ketoprofen-2.50-g_Fastum-2.5-gel_A.-Menarini-Industrie-Farmaceutiche-Riunite-s.r.l..pdf#page=1'],
        ] as [$sku, $topic, $url]) {
            Product::where('sku', $sku)->whereNull('health_topic')->update(['health_topic' => $topic, 'health_topic_source_url' => $url]);
        }

        $this->call(ArticleSeeder::class);
    }
}
