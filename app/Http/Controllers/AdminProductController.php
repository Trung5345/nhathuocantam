<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Enums\ProductType;
use App\Models\Article;
use App\Models\Brand;
use App\Models\Category;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Supplier;
use App\Services\Inventory;
use App\Services\ProductPhoto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class AdminProductController extends Controller
{
    public function index(Request $request)
    {
        $term = trim(mb_substr($request->string('q')->toString(), 0, 100));
        $type = ProductType::tryFrom($request->string('type')->toString());
        $products = Product::with('category', 'photos')->search($term)
            ->when($type, fn ($query) => $query->where('product_type', $type))->latest('id')->paginate(10)->withQueryString();

        return view('admin.products.index', compact('products', 'term', 'type'));
    }

    public function create()
    {
        return $this->form(new Product(['product_type' => ProductType::Unverified]));
    }

    public function store(Request $request)
    {
        $this->save($request, new Product);

        return redirect()->route('admin.products.index')->with('success', 'Đã thêm sản phẩm.');
    }

    public function edit(Product $product)
    {
        return $this->form($product);
    }

    public function update(Request $request, Product $product)
    {
        $this->save($request, $product);

        return redirect()->route('admin.products.index')->with('success', 'Đã cập nhật sản phẩm.');
    }

    public function destroy(Product $product)
    {
        $images = DB::transaction(function () use ($product) {
            $current = Product::lockForUpdate()->findOrFail($product->id);
            if ($current->batches()->where('quantity', '>', 0)->exists()
                || OrderItem::where('product_id', $current->id)->whereHas('order', fn ($query) => $query->whereIn('status', OrderStatus::activeValues()))->exists()) {
                throw ValidationException::withMessages(['product' => 'Sản phẩm còn tồn theo lô hoặc có đơn đang xử lý.']);
            }
            $paths = $current->photos()->pluck('path')->prepend($current->image)->all();
            $current->delete();

            return $paths;
        }, 3);
        foreach ($images as $image) {
            $this->deleteUpload($image);
        }

        return back()->with('success', 'Đã xóa sản phẩm.');
    }

    private function form(Product $product)
    {
        return view('admin.products.form', [
            'product' => $product->load('photos'),
            'categories' => Category::orderBy('name')->get(),
            'brands' => Brand::orderBy('name')->get(),
            'suppliers' => Supplier::orderBy('name')->get(),
            'topics' => Article::whereNotNull('topic')->distinct()->orderBy('topic')->pluck('topic'),
        ]);
    }

    private function save(Request $request, Product $product): void
    {
        $sku = Rule::unique('products');
        if ($product->exists) {
            $sku->ignore($product);
        }
        $data = $request->validate([
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:150'],
            'sku' => ['required', 'alpha_dash:ascii', 'max:32', $sku],
            'price' => ['required', 'integer', 'min:0', 'max:100000000'],
            'compare_at_price' => ['nullable', 'integer', 'gt:price', 'max:100000000'],
            'supplier_id' => ['nullable', 'integer', 'exists:suppliers,id'],
            'sale_units_text' => ['nullable', 'string', 'max:200'],
            'storage_instructions' => ['nullable', 'string', 'max:3000'],
            'health_topic' => ['nullable', 'string', 'max:100', 'exists:articles,topic'],
            'health_topic_source_url' => ['nullable', 'required_with:health_topic', 'url:http,https', 'max:2048'],
            'price_kind' => ['sometimes', Rule::in(['simulated', 'reference', 'missing'])],
            'price_collected_on' => ['nullable', 'required_if:price_kind,reference', 'date_format:Y-m-d'],
            'stock' => ['required', 'integer', 'between:0,1000000000'],
            'original_stock' => ['nullable', 'integer', 'min:0'],
            'unit' => ['required', 'string', 'max:30'],
            'description' => ['nullable', 'string', 'max:3000'],
            'product_type' => ['sometimes', Rule::enum(ProductType::class)],
            'online_enabled' => ['sometimes', 'boolean'],
            'brand_id' => ['nullable', 'integer', 'exists:brands,id'],
            'source_url' => ['nullable', 'url:http,https', 'max:2048'],
            'information_source_url' => ['nullable', 'url:http,https', 'max:2048'],
            'source_checked_on' => ['nullable', 'date_format:Y-m-d'],
            'registration_number' => ['nullable', 'string', 'max:80', Rule::unique('products')->ignore($product)],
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
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072', 'dimensions:max_width=5000,max_height=5000'],
            'gallery' => ['nullable', 'array', 'max:4'],
            'gallery.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072', 'dimensions:max_width=5000,max_height=5000'],
            'remove_gallery' => ['nullable', 'array', 'max:4'],
            'remove_gallery.*' => ['integer', 'distinct'],
            'image_source_url' => ['nullable', 'url:http,https', 'max:2048'],
            'packaging_reference_url' => ['nullable', 'url:http,https', 'max:2048'],
            'image_license' => ['nullable', 'string', 'max:100'],
            'image_credit' => ['nullable', 'string', 'max:255'],
        ]);
        $removed = $data['remove_gallery'] ?? [];
        unset($data['image'], $data['gallery'], $data['remove_gallery']);
        if (array_key_exists('sale_units_text', $data)) {
            $data['sale_units'] = $this->saleUnits($data['sale_units_text'], $data['unit']);
            unset($data['sale_units_text']);
        }
        $data['description'] = $data['description'] ?? $product->description ?? '';
        $type = ProductType::from($data['product_type'] ?? ($product->exists ? $product->product_type->value : ProductType::Unverified->value));
        $data['product_type'] = $type;
        $kind = $data['price_kind'] ?? $product->price_kind;
        if (($kind === 'missing') !== ((int) $data['price'] === 0)) {
            throw ValidationException::withMessages(['price' => 'Chỉ dùng giá 0 khi chọn “Chưa có giá”.']);
        }
        $data['online_enabled'] = in_array($type, [ProductType::OTC, ProductType::NonDrug], true)
            && (bool) ($data['online_enabled'] ?? $product->online_enabled);
        $provenance = array_replace($product->only(['source_url', 'source_checked_on']), $data);
        if ($data['online_enabled'] && (! $provenance['source_url'] || ! $provenance['source_checked_on'])) {
            throw ValidationException::withMessages(['source_url' => 'Cần URL nguồn và ngày kiểm tra trước khi mở đặt mua.']);
        }
        $originalStock = isset($data['original_stock']) ? (int) $data['original_stock'] : null;
        unset($data['original_stock']);

        $gallery = [];
        if (($request->hasFile('image') || $request->hasFile('gallery')) && ! $request->boolean('image_permission')) {
            throw ValidationException::withMessages(['image' => 'Hãy xác nhận quyền sử dụng ảnh tải lên.']);
        }

        try {
            if ($request->hasFile('image')) {
                $data['image'] = app(ProductPhoto::class)->store($request->file('image'));
                $data['image_license'] ??= 'Quyền sử dụng do quản trị xác nhận';
                $data['image_credit'] ??= 'Ảnh tải lên bởi quản trị';
                $data['image_source_url'] ??= null;
            } else {
                unset($data['image_source_url'], $data['image_license'], $data['image_credit']);
            }
            foreach ($request->file('gallery', []) ?? [] as $photo) {
                $gallery[] = app(ProductPhoto::class)->store($photo);
            }
            $replaced = DB::transaction(function () use ($data, $product, $request, $originalStock, $gallery, $removed) {
                $current = $product->exists ? Product::lockForUpdate()->findOrFail($product->id) : new Product;
                $previous = $current->image;
                $before = (int) $current->stock;
                if ($product->exists && $originalStock !== null && $originalStock !== $before) {
                    if ($originalStock !== (int) $data['stock']) {
                        throw ValidationException::withMessages(['stock' => 'Tồn kho vừa thay đổi. Hãy tải lại biểu mẫu trước khi điều chỉnh.']);
                    }
                    unset($data['stock']);
                }
                $current->fill($data)->save();
                app(Inventory::class)->updateLegacyStock($current, $before, $request->user()->id);
                $removedPaths = $current->photos()->whereKey($removed)->pluck('path')->all();
                if (count($removedPaths) !== count($removed)) {
                    throw ValidationException::withMessages(['gallery' => 'Ảnh bị xóa phải thuộc sản phẩm đang chỉnh sửa.']);
                }
                $current->photos()->whereKey($removed)->delete();
                if ($current->photos()->count() + count($gallery) > 4) {
                    throw ValidationException::withMessages(['gallery' => 'Bộ ảnh chỉ chứa tối đa 4 ảnh bổ sung.']);
                }
                foreach ($gallery as $path) {
                    $current->photos()->create(['path' => $path]);
                }

                return isset($data['image']) ? [...$removedPaths, $previous] : $removedPaths;
            }, 3);
        } catch (Throwable $exception) {
            $this->deleteUpload($data['image'] ?? null);
            foreach ($gallery as $path) {
                $this->deleteUpload($path);
            }
            throw $exception;
        }

        foreach ($replaced as $path) {
            $this->deleteUpload($path);
        }
    }

    private function saleUnits(?string $text, string $baseUnit): array
    {
        $units = [];
        foreach (preg_split('/\R/', trim($text ?? ''), -1, PREG_SPLIT_NO_EMPTY) as $line) {
            [$unit, $factor] = array_pad(array_map('trim', explode('|', $line, 2)), 2, '');
            if ($unit === '' || mb_strlen($unit) > 30 || $baseUnit === $unit || isset($units[$unit])
                || ! ctype_digit($factor) || (int) $factor < 2 || (int) $factor > 99 || count($units) >= 4) {
                throw ValidationException::withMessages(['sale_units_text' => 'Nhập tối đa 4 đơn vị riêng, mỗi dòng theo dạng Tên đơn vị | Hệ số từ 2 đến 99.']);
            }
            $units[$unit] = (int) $factor;
        }

        return $units;
    }

    private function deleteUpload(?string $image): void
    {
        $disk = ProductPhoto::disk($image);
        if ($disk && ! str_starts_with($image, 'products/obf-')) {
            Storage::disk($disk)->delete($image);
        }
    }
}
