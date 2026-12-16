<?php

namespace App\Services;

use App\Enums\ProductType;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use RuntimeException;
use SplFileObject;

class CatalogImport
{
    public function read(string $path): array
    {
        if (! is_file($path) || ! is_readable($path) || filesize($path) > 16 * 1024 * 1024) {
            throw new InvalidArgumentException('Tệp không đọc được hoặc lớn hơn 16 MB.');
        }

        $rows = match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
            'json' => json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR),
            'csv' => $this->readCsv($path),
            default => throw new InvalidArgumentException('Chỉ hỗ trợ CSV hoặc JSON.'),
        };
        if (! is_array($rows) || ! array_is_list($rows) || count($rows) > 5000) {
            throw new InvalidArgumentException('Tệp phải chứa một danh sách tối đa 5.000 sản phẩm.');
        }

        return $rows;
    }

    public function import(array $rows): array
    {
        $results = ['created' => 0, 'updated' => 0, 'images' => 0];

        DB::transaction(function () use ($rows, &$results) {
            $seen = [];
            foreach ($rows as $index => $row) {
                $data = $this->validate($row, $index);
                $sku = $data['sku'];
                if (isset($seen[$sku])) {
                    throw new InvalidArgumentException('Dòng '.($index + 1).": mã trùng trong tệp: {$sku}.");
                }
                $seen[$sku] = true;
                $existing = Product::where('sku', $sku)->lockForUpdate()->first();
                if ($existing && ! $existing->source_url) {
                    throw new InvalidArgumentException('Dòng '.($index + 1).": mã {$sku} thuộc sản phẩm cũ chưa có nguồn. Hãy dùng mã khác.");
                }
                if (isset($data['registration_number']) && Product::where('registration_number', $data['registration_number'])->where('sku', '!=', $sku)->exists()) {
                    throw new InvalidArgumentException('Dòng '.($index + 1).': số đăng ký đã thuộc sản phẩm khác.');
                }
                $category = Category::updateOrCreate(['name' => $data['category']], []);
                $brand = isset($data['brand']) ? Brand::updateOrCreate(['name' => $data['brand']], []) : null;
                $attributes = Arr::except($data, ['sku', 'category', 'brand']);
                $attributes['category_id'] = $category->id;
                $attributes['brand_id'] = $brand?->id;
                $attributes['description'] ??= $existing?->description ?? '';
                if (! $existing) {
                    $attributes['stock'] = 0;
                }
                if (array_key_exists('image', $attributes) && $attributes['image'] === null) {
                    $attributes = Arr::except($attributes, ['image', 'image_source_url', 'image_credit', 'image_license']);
                }
                $attributes['online_enabled'] = in_array($data['product_type'], [ProductType::NonDrug->value, ProductType::OTC->value], true)
                    && (bool) ($data['online_enabled'] ?? false);
                $product = Product::updateOrCreate(['sku' => $sku], $attributes);
                $results[$product->wasRecentlyCreated ? 'created' : 'updated']++;
                $results['images'] += (int) isset($attributes['image']);
            }
        });

        return $results;
    }

    public function importPhotos(array $rows): array
    {
        return DB::transaction(function () use ($rows) {
            $result = ['added' => 0, 'skipped' => 0];
            $seen = [];
            foreach ($rows as $index => $row) {
                $data = $this->validate($row, $index, photosOnly: true);
                $sku = $data['sku'];
                $line = $index + 1;
                if (isset($seen[$sku])) {
                    throw new InvalidArgumentException("Dòng {$line}: mã trùng trong tệp: {$sku}.");
                }
                $seen[$sku] = true;
                $product = Product::with('photos')->where('sku', $sku)->lockForUpdate()->first();
                if (! $product) {
                    throw new InvalidArgumentException("Dòng {$line}: không tìm thấy sản phẩm {$sku}.");
                }
                if ($product->photoUrls() !== []) {
                    $result['skipped']++;
                    continue;
                }
                $product->update(Arr::except($data, ['sku']));
                $result['added']++;
            }

            return $result;
        }, 3);
    }

    private function validate(mixed $row, int $index, bool $photosOnly = false): array
    {
        if (! is_array($row)) {
            throw new InvalidArgumentException('Dòng '.($index + 1).': cần đối tượng sản phẩm.');
        }
        $row = array_map(fn ($value) => is_string($value) ? (trim($value) === '' ? null : trim($value)) : $value, $row);
        if (is_string($row['sku'] ?? null)) {
            $row['sku'] = strtoupper($row['sku']);
        }

        $rules = [
            'sku' => ['required', 'alpha_dash:ascii', 'max:32'],
            'name' => ['required', 'string', 'max:150'],
            'category' => ['required', 'string', 'max:100'],
            'brand' => ['nullable', 'string', 'max:120'],
            'product_type' => ['required', Rule::in(['otc', 'prescription', 'non_drug', 'unverified'])],
            'online_enabled' => ['nullable', 'boolean'],
            'source_url' => ['required', 'url:http,https', 'max:2048'],
            'information_source_url' => ['nullable', 'url:http,https', 'max:2048'],
            'price_source_url' => ['nullable', 'url:http,https', 'max:2048'],
            'source_checked_on' => ['required', 'date_format:Y-m-d'],
            'registration_number' => ['nullable', 'string', 'max:80'],
            'manufacturer' => ['nullable', 'string', 'max:255'],
            'dosage_form' => ['nullable', 'string', 'max:255'],
            'strength' => ['nullable', 'string', 'max:255'],
            'ingredients' => ['nullable', 'string', 'max:4000'],
            'packaging' => ['nullable', 'string', 'max:4000'],
            'indications' => ['nullable', 'string', 'max:10000'],
            'directions' => ['nullable', 'string', 'max:10000'],
            'contraindications' => ['nullable', 'string', 'max:10000'],
            'side_effects' => ['nullable', 'string', 'max:10000'],
            'warnings' => ['nullable', 'string', 'max:10000'],
            'storage_instructions' => ['nullable', 'string', 'max:3000'],
            'description' => ['nullable', 'string', 'max:3000'],
            'unit' => ['required', 'string', 'max:30'],
            'price' => ['required', 'integer', 'between:0,100000000'],
            'price_kind' => ['required', Rule::in(['reference', 'simulated', 'missing'])],
            'price_collected_on' => ['nullable', 'required_if:price_kind,reference', 'date_format:Y-m-d'],
            'image' => [$photosOnly ? 'required' : 'nullable', 'string', 'regex:~\Aproducts/[A-Za-z0-9_-]+\.webp\z~'],
            'image_source_url' => $photosOnly ? ['nullable', 'url:http,https', 'max:2048']
                : ['nullable', 'required_with:image', 'url:http,https', 'max:2048'],
            'packaging_reference_url' => ['nullable', 'url:http,https', 'max:2048'],
            'image_license' => ['nullable', 'required_with:image', 'string', 'max:100'],
            'image_credit' => ['nullable', 'required_with:image', 'string', 'max:255'],
        ];
        if ($photosOnly) {
            $rules = Arr::only($rules, ['sku', 'image', 'image_source_url', 'image_license', 'image_credit']);
        }
        $validator = Validator::make($row, $rules);

        $prefix = 'Dòng '.($index + 1).': ';
        if ($validator->fails()) {
            throw new InvalidArgumentException($prefix.$validator->errors()->first());
        }
        $data = $validator->validated();
        if (! $photosOnly && ($data['price_kind'] === 'missing') !== ((int) $data['price'] === 0)) {
            throw new InvalidArgumentException($prefix.'chỉ dùng giá 0 khi giá chưa có.');
        }
        if (isset($data['image'])) {
            $disk = Storage::disk('public');
            $bytes = $disk->exists($data['image']) && $disk->size($data['image']) <= 1024 * 1024
                ? $disk->get($data['image']) : null;
            $size = $bytes ? @getimagesizefromstring($bytes) : false;
            if (! $size || $size[0] !== ProductPhoto::SIZE || $size[1] !== ProductPhoto::SIZE || $size['mime'] !== 'image/webp') {
                throw new InvalidArgumentException($prefix.'ảnh phải có sẵn trong public disk dưới dạng WebP 640 × 640, tối đa 1 MB.');
            }
        }

        return $data;
    }

    private function readCsv(string $path): array
    {
        $file = new SplFileObject($path);
        $header = $file->fgetcsv(',', '"', '');
        if (! $header || ! is_string($header[0])) {
            throw new RuntimeException('CSV thiếu dòng tên cột.');
        }

        $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);
        $header = array_map(fn ($field) => trim($field ?? ''), $header);
        if (in_array('', $header, true) || count(array_unique($header)) !== count($header)) {
            throw new RuntimeException('Tên cột CSV trống hoặc trùng.');
        }
        $rows = [];
        while (! $file->eof()) {
            $row = $file->fgetcsv(',', '"', '');
            if ($row === false || $row === [null]) {
                continue;
            }
            if (count($row) !== count($header) || count($rows) >= 5000) {
                throw new RuntimeException('CSV sai số cột hoặc vượt quá 5.000 dòng tại hàng '.($file->key() + 1).'.');
            }
            $rows[] = array_combine($header, $row);
        }

        return $rows;
    }
}
