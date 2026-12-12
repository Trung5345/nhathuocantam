<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminCategoryController extends Controller
{
    public function index(Request $request)
    {
        $term = $request->string('q')->limit(100, '')->trim()->toString();
        $level = $request->string('level')->toString();

        return view('admin.categories.index', [
            'categories' => Category::withCount('products')->with('parent')->when($term !== '', fn ($query) => $query->whereLike('name', '%'.$term.'%'))
                ->when($level === 'root', fn ($query) => $query->whereNull('parent_id'))
                ->when($level === 'child', fn ($query) => $query->whereNotNull('parent_id'))
                ->orderBy('name')->paginate(10)->withQueryString(),
            'term' => $term, 'level' => $level,
        ]);
    }

    public function create()
    {
        return view('admin.categories.form', ['category' => new Category, 'parents' => Category::whereNull('parent_id')->orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        DB::transaction(fn () => Category::create($this->validated($request)), 3);

        return redirect()->route('admin.categories.index')->with('success', 'Đã thêm danh mục.');
    }

    public function edit(Category $category)
    {
        $parents = Category::whereNull('parent_id')->whereKeyNot($category->id)->orderBy('name')->get();

        return view('admin.categories.form', compact('category', 'parents'));
    }

    public function update(Request $request, Category $category)
    {
        DB::transaction(function () use ($request, $category) {
            Category::orderBy('id')->lockForUpdate()->get(['id']);
            $category->update($this->validated($request, $category));
        }, 3);

        return redirect()->route('admin.categories.index')->with('success', 'Đã cập nhật danh mục.');
    }

    public function destroy(Category $category)
    {
        if ($category->children()->exists()) {
            return back()->withErrors(['category' => 'Hãy chuyển danh mục con trước khi xóa danh mục cha.']);
        }
        try {
            $category->delete();
        } catch (QueryException $exception) {
            if (! $category->products()->exists()) {
                throw $exception;
            }

            return back()->withErrors(['category' => 'Hãy chuyển các sản phẩm sang danh mục khác trước khi xóa.']);
        }

        return back()->with('success', 'Đã xóa danh mục.');
    }

    private function validated(Request $request, ?Category $category = null): array
    {
        $name = Rule::unique('categories');
        if ($category) {
            $name->ignore($category);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', $name],
            'description' => ['nullable', 'string', 'max:600'],
            'parent_id' => ['nullable', 'integer', 'exists:categories,id'],
        ]);
        if (isset($data['parent_id'])) {
            $parent = Category::lockForUpdate()->findOrFail($data['parent_id']);
            if ($parent->parent_id || $parent->is($category) || $category?->children()->exists()) {
                throw ValidationException::withMessages(['parent_id' => 'Chọn một danh mục gốc. Danh mục cha không thể chuyển xuống cấp con.']);
            }
        }

        return $data;
    }
}
