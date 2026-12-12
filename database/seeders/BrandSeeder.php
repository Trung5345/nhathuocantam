<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Services\CatalogImport;
use Illuminate\Database\Seeder;

class BrandSeeder extends Seeder
{
    public function run(): void
    {
        $rows = app(CatalogImport::class)->read(database_path('data/catalog.json'));
        foreach (array_unique(array_filter(array_column($rows, 'brand'))) as $name) {
            Brand::updateOrCreate(['name' => $name], []);
        }
    }
}
