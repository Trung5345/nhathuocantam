<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Services\CatalogImport;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $rows = app(CatalogImport::class)->read(database_path('data/catalog.json'));
        foreach (array_unique(array_column($rows, 'category')) as $name) {
            Category::updateOrCreate(['name' => $name], []);
        }
    }
}
