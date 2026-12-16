<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Brand;
use App\Models\Supplier;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class AdminResourceController extends Controller
{
    public function index(Request $request)
    {
        [$resource, $title, $model, $fields, $search] = $this->config($request);
        $term = trim($request->string('q')->limit(100, '')->toString());
        $filter = $request->string('state')->toString();
        $query = $model::query()->when($term !== '', fn ($query) => $query->whereLike($search, '%'.$term.'%'));
        if ($resource === 'articles' && in_array($filter, ['published', 'draft'], true)) {
            $query->where('published', $filter === 'published');
        }
        if (in_array($resource, ['brands', 'suppliers'], true) && in_array($filter, ['linked', 'unused'], true)) {
            $filter === 'linked' ? $query->has('products') : $query->doesntHave('products');
        }
        $records = $query->latest('id')->paginate(15)->withQueryString();

        return view('admin.resources.index', compact('resource', 'title', 'fields', 'records', 'term', 'filter'));
    }

    public function create(Request $request)
    {
        return $this->form($request);
    }

    public function store(Request $request)
    {
        [$resource, , $model] = $this->config($request);
        $this->save($request, $resource, new $model);

        return redirect()->route('admin.'.$resource.'.index')->with('success', 'Đã thêm bản ghi.');
    }

    public function edit(Request $request, int $record)
    {
        return $this->form($request, $record);
    }

    public function update(Request $request, int $record)
    {
        [$resource, , $model] = $this->config($request);
        $item = $model::findOrFail($record);
        $this->save($request, $resource, $item);

        return redirect()->route('admin.'.$resource.'.index')->with('success', 'Đã lưu thay đổi.');
    }

    public function destroy(Request $request, int $record)
    {
        [, , $model] = $this->config($request);
        $item = $model::findOrFail($record);
        if (method_exists($item, 'products') && $item->products()->exists()) {
            return back()->withErrors(['record' => 'Bản ghi đang được dùng trong danh mục sản phẩm.']);
        }
        $item->delete();
        if ($item instanceof Article && $item->cover_path) {
            Storage::disk('local')->delete($item->cover_path);
        }

        return back()->with('success', 'Đã xóa bản ghi.');
    }

    private function form(Request $request, ?int $record = null)
    {
        [$resource, $title, $model, $fields] = $this->config($request);
        $item = $record ? $model::findOrFail($record) : new $model;

        return view('admin.resources.form', compact('resource', 'title', 'fields', 'item'));
    }

    private function config(Request $request): array
    {
        return match (true) {
            $request->routeIs('admin.brands.*') => ['brands', 'Thương hiệu', Brand::class, [
                'name' => ['Tên thương hiệu', 'text', true],
            ], 'name'],
            $request->routeIs('admin.suppliers.*') => ['suppliers', 'Nhà cung cấp', Supplier::class, [
                'name' => ['Tên nhà cung cấp', 'text', true], 'email' => ['Email', 'email', false],
                'phone' => ['Điện thoại', 'tel', false], 'address' => ['Địa chỉ', 'text', false],
            ], 'name'],
            default => ['articles', 'Bài viết', Article::class, [
                'title' => ['Tiêu đề', 'text', true], 'slug' => ['Đường dẫn', 'text', true],
                'topic' => ['Nhóm bệnh lý', 'text', false], 'excerpt' => ['Tóm tắt', 'textarea', true],
                'body' => ['Nội dung', 'textarea', true], 'published' => ['Công khai', 'checkbox', false],
            ], 'title'],
        };
    }

    private function validated(Request $request, string $resource, ?Model $item = null): array
    {
        if ($resource === 'articles') {
            return $request->validate([
                'title' => ['required', 'string', 'max:160'],
                'slug' => ['required', 'alpha_dash:ascii', 'max:160', Rule::unique('articles')->ignore($item?->id)],
                'topic' => ['nullable', 'string', 'max:100'],
                'excerpt' => ['required', 'string', 'max:500'],
                'body' => ['required', 'string', 'max:15000'],
                'published' => ['required', 'boolean'],
                'cover_upload' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
                'remove_cover' => ['sometimes', 'boolean'],
            ]);
        }

        $rules = ['name' => ['required', 'string', $resource === 'brands' ? 'max:120' : 'max:150', Rule::unique($resource)->ignore($item?->id)]];
        if ($resource === 'suppliers') {
            $rules += ['email' => ['nullable', 'email', 'max:255'], 'phone' => ['nullable', 'string', 'max:30'], 'address' => ['nullable', 'string', 'max:250']];
        }

        return $request->validate($rules);
    }

    private function save(Request $request, string $resource, Model $item): void
    {
        $data = $this->validated($request, $resource, $item);
        $image = $data['cover_upload'] ?? null;
        $removeCover = $request->boolean('remove_cover');
        unset($data['cover_upload'], $data['remove_cover']);
        $item->fill($data);

        if (! $item instanceof Article || (! $image && ! $removeCover)) {
            $item->save();

            return;
        }

        $previous = $item->cover_path;
        $path = $image?->store('article-covers', 'local');
        if ($path === false) {
            throw ValidationException::withMessages(['cover_upload' => 'Không thể lưu ảnh bìa. Vui lòng thử lại.']);
        }

        try {
            $item->cover_path = $path;
            $item->save();
        } catch (Throwable $error) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }

            throw $error;
        }

        if ($previous) {
            Storage::disk('local')->delete($previous);
        }
    }
}
