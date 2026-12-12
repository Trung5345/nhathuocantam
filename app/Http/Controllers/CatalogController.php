<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Enums\ProductType;
use App\Models\Article;
use App\Models\Brand;
use App\Models\Category;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductPhoto as GalleryPhoto;
use App\Models\Promotion;
use App\Services\ProductPhoto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CatalogController extends Controller
{
    private const PRICE_RANGES = [
        'under-100k' => [null, 99999, 'Dưới 100.000 đ'],
        '100k-300k' => [100000, 300000, '100.000 đ – 300.000 đ'],
        'over-300k' => [300001, null, 'Trên 300.000 đ'],
    ];

    public function index(Request $request)
    {
        $term = trim($request->string('q')->limit(100, '')->toString());
        $category = max(0, $request->integer('category'));
        $brandIds = collect((array) $request->query('brand', []))
            ->map(fn ($id) => filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]))
            ->filter()->unique()->values()->all();
        $minimum = filter_var($request->query('min'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 100000000]]);
        $maximum = filter_var($request->query('max'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 100000000]]);
        $minimum = $minimum === false ? null : $minimum;
        $maximum = $maximum === false ? null : $maximum;
        $priceRanges = self::PRICE_RANGES;
        $priceRange = $request->string('price_range')->toString();
        if (($minimum !== null || $maximum !== null) || ! isset($priceRanges[$priceRange])) {
            $priceRange = '';
        }
        $priceError = $minimum !== null && $maximum !== null && $minimum > $maximum;
        [$low, $high] = $priceRanges[$priceRange] ?? [$minimum, $maximum];
        $sort = $request->string('sort')->toString();
        $type = ProductType::tryFrom($request->string('type')->toString());
        $topic = trim($request->string('topic')->limit(100, '')->toString());
        $offer = $request->boolean('offer');
        $promotion = Promotion::active()->latest('id')->first();
        $categories = Category::withCount('products')->orderBy('name')->get();
        $activeCategory = $categories->find($category);
        $categoryIds = $activeCategory
            ? $categories->where('parent_id', $category)->pluck('id')->prepend($category)->all() : [$category];

        $query = Product::with('category', 'brand', 'photos')->withSellableStock()->search($term)
            ->when($category, fn ($query) => $query->whereIn('category_id', $categoryIds))
            ->when($brandIds, fn ($query) => $query->whereIntegerInRaw('brand_id', $brandIds))
            ->when(! $priceError && ($low !== null || $high !== null), function ($query) use ($low, $high) {
                $query->where('price_kind', '!=', 'missing')->where('price', '>=', max(1, $low ?? 0));
                if ($high !== null) {
                    $query->where('price', '<=', $high);
                }
            })
            ->when($type, fn ($query) => $query->where('product_type', $type))
            ->when($topic !== '', fn ($query) => $query->where('health_topic', $topic))
            ->when($offer, fn ($query) => $this->offerQuery($query, $promotion));
        match ($sort) {
            'price-asc' => $query->orderByRaw('CASE WHEN price = 0 THEN 1 ELSE 0 END')->orderBy('price'),
            'price-desc' => $query->orderByDesc('price'),
            'name' => $query->orderBy('search_name'),
            default => $query->latest('id'),
        };
        $products = $query->orderBy('id')->paginate(8)->withQueryString();
        $showSpotlight = $request->routeIs('home') && $term === '' && ! $category && ! $type && ! $brandIds && ! $offer
            && $low === null && $high === null && $topic === '' && $sort === '' && $products->currentPage() === 1;

        if (! $showSpotlight) {
            $brands = Brand::whereHas('products')->orderBy('name')->get();

            return view('catalog.list', compact('term', 'category', 'brandIds', 'type', 'minimum', 'maximum', 'priceRange',
                'priceRanges', 'priceError', 'sort', 'topic', 'categories', 'activeCategory', 'brands', 'products', 'offer'));
        }

        $categoryCards = Category::whereHas('products')->withCount('products')
            ->with(['products' => fn ($query) => $query->with('photos')->where(fn ($products) => $products->where('image', 'like', 'products/%')->orWhereHas('photos'))->latest()->limit(1)])
            ->orderByDesc('products_count')->limit(8)->get();
        $topIds = OrderItem::whereNotNull('product_id')->whereHas('order', fn ($query) => $query->where('status', OrderStatus::Completed))
            ->groupBy('product_id')->orderByRaw('SUM(quantity) DESC')->limit(4)->pluck('product_id');
        $bestsellers = Product::with('category', 'brand', 'photos')->withSellableStock()
            ->whereKey($topIds->all())->get()->sortBy(fn ($product) => $topIds->search($product->id))->values();
        $allRankedBySales = $bestsellers->count() === 4;
        if (! $allRankedBySales) {
            $featured = Product::with('category', 'brand', 'photos')->withSellableStock()
                ->whereNotIn('id', $bestsellers->modelKeys())->where(fn ($query) => $query->where('image', 'like', 'products/%')->orWhereHas('photos'))
                ->where('price', '>', 0)->where('stock', '>', 0)->where('online_enabled', true)
                ->orderByDesc('stock')->latest('id')->lazy(16)
                ->filter(fn (Product $product) => $product->canBuyOnline() && $product->sellableStock() > 0)
                ->take(4 - $bestsellers->count());
            $bestsellers = $bestsellers->concat($featured);
        }
        $offers = $this->offerQuery(Product::with('category', 'brand', 'photos')->withSellableStock(), $promotion)
            ->orderByDesc('stock')->latest('id')->limit(4)->get();
        $brands = Brand::whereHas('products')->withCount('products')->orderByDesc('products_count')->orderBy('name')->limit(8)->get();
        $articles = Article::where('published', true)->latest('id')->limit(3)->get();
        $topics = Article::where('published', true)->whereNotNull('topic')->orderBy('topic')->distinct()->pluck('topic');

        return view('catalog.index', compact('products', 'promotion', 'categoryCards', 'bestsellers', 'allRankedBySales',
            'offers', 'brands', 'articles', 'topics'));
    }

    public function suggestions(Request $request)
    {
        $term = trim($request->string('q')->limit(80, '')->toString());
        if (mb_strlen($term) < 2) {
            return response()->json([]);
        }

        return response()->json(Product::with('photos')->search($term)->orderBy('name')->limit(7)->get()->map(fn (Product $product) => [
            'name' => $product->name, 'url' => route('products.show', $product),
            'image' => $product->imageUrl(), 'type' => $product->product_type->label(),
        ]));
    }

    public function show(Product $product)
    {
        $product->loadSellableStock();
        $product->load('category.parent', 'brand', 'photos');
        $related = Product::with('category', 'brand', 'photos')->withSellableStock()
            ->where('category_id', $product->category_id)->whereKeyNot($product->id)->orderByDesc('stock')->limit(4)->get();

        return view('catalog.show', compact('product', 'related'));
    }

    public function image(Product $product)
    {
        return $this->servePhoto($product, $product->image);
    }

    public function galleryImage(Product $product, GalleryPhoto $photo)
    {
        abort_unless($product->id === $photo->product_id, 404);

        return $this->servePhoto($product, $photo->path);
    }

    private function servePhoto(Product $product, ?string $path)
    {
        $disk = ProductPhoto::disk($path);
        if (! $disk || ! Storage::disk($disk)->exists($path)) {
            return redirect($product->imageUrl());
        }

        return Storage::disk($disk)->response($path, null, [
            'Cache-Control' => 'public, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function offerQuery($query, ?Promotion $promotion)
    {
        return $query->where('price', '>', 0)->where(function ($query) use ($promotion) {
            $query->whereColumn('compare_at_price', '>', 'price');
            if ($promotion) {
                $query->orWhere(function ($query) {
                    $query->where('online_enabled', true)->whereIn('product_type', ['otc', 'non_drug']);
                });
            }
        });
    }
}
