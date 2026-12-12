<?php

namespace App\Http\Controllers;

use App\Enums\ProductType;
use App\Models\Product;
use Illuminate\Http\Request;

class PharmacistCatalogController extends Controller
{
    public function index(Request $request)
    {
        $term = trim(mb_substr($request->string('q')->toString(), 0, 100));
        $type = ProductType::tryFrom($request->string('type')->toString());
        $products = Product::with('category', 'brand', 'photos')->search($term)
            ->when($type, fn ($query) => $query->where('product_type', $type))
            ->orderBy('name')->paginate(15)->withQueryString();

        return view('pharmacist.catalog.index', compact('term', 'type', 'products'));
    }

    public function show(Product $product)
    {
        return view('pharmacist.catalog.show', ['product' => $product->load('category', 'brand', 'photos')]);
    }
}
