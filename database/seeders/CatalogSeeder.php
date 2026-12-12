<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UserSeeder::class, CategorySeeder::class, BrandSeeder::class, ProductSeeder::class,
            ProductBatchSeeder::class, OrderSeeder::class, ConsultationSeeder::class,
        ]);
    }
}
