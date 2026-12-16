<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UserSeeder::class, CategorySeeder::class, BrandSeeder::class, ProductSeeder::class, CatalogSubcategorySeeder::class,
            ProductBatchSeeder::class, SeasonalStockSeeder::class, OrderSeeder::class, ConsultationSeeder::class,
        ]);
    }
}
