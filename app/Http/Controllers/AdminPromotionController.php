<?php

namespace App\Http\Controllers;

use App\Models\Promotion;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminPromotionController extends Controller
{
    public function index(Request $request)
    {
        $term = $request->string('q')->limit(100, '')->trim()->toString();
        $state = $request->string('state')->toString();
        $promotions = Promotion::when($term !== '', fn ($query) => $query->where(fn ($matches) => $matches
            ->whereLike('code', '%'.$term.'%')->orWhereLike('name', '%'.$term.'%')))
            ->when($state === 'active', fn ($query) => $query->active())
            ->when($state === 'disabled', fn ($query) => $query->where('enabled', false))
            ->latest('id')->paginate(12)->withQueryString();

        return view('admin.promotions.index', compact('promotions', 'term', 'state'));
    }

    public function create()
    {
        return view('admin.promotions.form', ['promotion' => new Promotion(['enabled' => true])]);
    }

    public function store(Request $request)
    {
        Promotion::create($this->validated($request));

        return redirect()->route('admin.promotions.index')->with('success', 'Đã tạo khuyến mãi.');
    }

    public function edit(Promotion $promotion)
    {
        return view('admin.promotions.form', compact('promotion'));
    }

    public function update(Request $request, Promotion $promotion)
    {
        $promotion->update($this->validated($request, $promotion));

        return redirect()->route('admin.promotions.index')->with('success', 'Đã cập nhật khuyến mãi.');
    }

    public function destroy(Promotion $promotion)
    {
        $promotion->delete();

        return back()->with('success', 'Đã xóa khuyến mãi.');
    }

    private function validated(Request $request, ?Promotion $promotion = null): array
    {
        if (is_string($request->input('code'))) {
            $request->merge(['code' => Promotion::normalizeCode($request->input('code'))]);
        }
        $unique = Rule::unique('promotions');
        if ($promotion) {
            $unique->ignore($promotion);
        }

        return $request->validate([
            'code' => ['required', 'alpha_dash:ascii', 'max:32', $unique],
            'name' => ['required', 'string', 'max:150'],
            'discount_percent' => ['required', 'integer', 'between:1,100'],
            'starts_on' => ['required', 'date_format:Y-m-d'],
            'ends_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
            'enabled' => ['required', 'boolean'],
        ]);
    }
}
