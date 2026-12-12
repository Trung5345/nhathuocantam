<?php

namespace Database\Seeders;

use App\Services\CatalogImport;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(CatalogImport $importer): void
    {
        $result = $importer->import($importer->read(database_path('data/catalog.json')));
        $this->command?->info("Sản phẩm mới {$result['created']}, cập nhật {$result['updated']}, ảnh {$result['images']}.");
    }
}
