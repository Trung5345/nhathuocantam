<?php

namespace App\Console\Commands;

use App\Services\CatalogImport;
use Illuminate\Console\Command;
use Throwable;

class ImportCatalog extends Command
{
    protected $signature = 'catalog:import
        {path : Tệp CSV hoặc JSON trên máy}
        {--photos-only : Chỉ bổ sung ảnh còn thiếu theo SKU}';

    protected $description = 'Nhập danh mục sản phẩm có nguồn. Tệp lỗi sẽ được hoàn tác toàn bộ.';

    public function handle(CatalogImport $importer): int
    {
        try {
            $rows = $importer->read($this->argument('path'));
            if ($this->option('photos-only')) {
                $result = $importer->importPhotos($rows);
                $this->info("Đã bổ sung {$result['added']} ảnh, {$result['skipped']} sản phẩm đã có ảnh.");

                return self::SUCCESS;
            }

            $result = $importer->import($rows);
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info("Thêm mới {$result['created']}, cập nhật {$result['updated']}, ảnh hợp lệ {$result['images']}.");

        return self::SUCCESS;
    }
}
