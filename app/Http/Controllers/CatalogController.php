<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Enums\ProductType;
use App\Models\Article;
use App\Models\Brand;
use App\Models\Category;
use App\Models\HomeSlide;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductPhoto as GalleryPhoto;
use App\Models\Promotion;
use App\Services\ProductPhoto;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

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
        $healthGuide = $this->matchHealthGuide($term);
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
        $visibleProducts = fn ($query) => $query->visibleInCatalog();
        $categories = Category::visibleInStorefront()->orderBy('name')->get();
        $activeCategory = $categories->find($category);
        if ($category && ! $activeCategory) {
            $activeCategory = Category::find($category);
        }
        $categoryIds = $activeCategory
            ? $categories->where('parent_id', $category)->pluck('id')->prepend($category)->all() : [$category];

        $query = $this->searchProducts($term, $healthGuide)->with('category', 'brand', 'photos')->withSellableStock()
            ->when($category, fn ($query) => $query->whereIn('category_id', $categoryIds))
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
        $showSpotlight = $request->routeIs('home') && $term === '' && ! $category && ! $type && ! $brandIds && ! $offer
            && $low === null && $high === null && $topic === '' && $sort === '' && Paginator::resolveCurrentPage() === 1;

        if (! $showSpotlight) {
            $brandCounts = (clone $query)->reorder()->whereNotNull('brand_id')
                ->select('brand_id')->selectRaw('COUNT(*) AS matching_products')
                ->groupBy('brand_id')->pluck('matching_products', 'brand_id');
            $brands = Brand::whereIntegerInRaw('id', $brandCounts->keys()->merge($brandIds)->unique()->all())
                ->orderBy('name')->get();
            $products = $query->when($brandIds, fn ($query) => $query->whereIntegerInRaw('brand_id', $brandIds))
                ->orderBy('id')->paginate(8)->withQueryString();

            return view('catalog.list', compact('term', 'category', 'brandIds', 'type', 'minimum', 'maximum', 'priceRange',
                'priceRanges', 'priceError', 'sort', 'topic', 'categories', 'activeCategory', 'brands', 'brandCounts', 'products', 'offer', 'healthGuide'));
        }

        $available = fn ($query) => $query->visibleInCatalog()->purchasableInStock();
        $availableCards = $available(Product::with('category', 'brand', 'photos')->withSellableStock());
        $products = $query->purchasableInStock()->limit(8)->get();
        $coverProduct = fn ($query) => $available($query)->with('photos')->latest()->limit(1);
        $categoryCards = Category::whereHas('products', $visibleProducts)->withCount(['products' => $visibleProducts])
            ->orderByDesc('products_count')->orderBy('name')->limit(12)->get();
        $topIds = OrderItem::whereHas('product', $available)->whereHas('order', fn ($query) => $query->where('status', OrderStatus::Completed))
            ->groupBy('product_id')->orderByRaw('SUM(quantity) DESC')->limit(4)->pluck('product_id');
        $bestsellers = (clone $availableCards)
            ->whereKey($topIds->all())->get()->sortBy(fn ($product) => $topIds->search($product->id))->values();
        $allRankedBySales = $bestsellers->count() === 4;
        if (! $allRankedBySales) {
            $featured = (clone $availableCards)->whereNotIn('id', $bestsellers->modelKeys())
                ->orderByDesc('stock')->latest('id')->limit(4 - $bestsellers->count())->get();
            $bestsellers = $bestsellers->concat($featured);
        }
        $offers = $this->offerQuery(clone $availableCards, $promotion)
            ->orderByDesc('stock')->latest('id')->limit(4)->get();
        $brands = Brand::whereHas('products', $visibleProducts)->withCount(['products' => $visibleProducts])
            ->withExists(['products as has_product_photo' => $available])->with(['products' => $coverProduct])
            ->orderByDesc('has_product_photo')->orderByDesc('products_count')->orderBy('name')->limit(5)->get();
        $featuredGuideSlugs = config('health-articles.featured');
        $articles = Article::where('published', true)->whereNotIn('slug', $featuredGuideSlugs)->latest('id')->limit(3)->get();
        $healthGuides = Article::where('published', true)->whereIn('slug', $featuredGuideSlugs)
            ->get()->sortBy(fn (Article $article) => array_search($article->slug, $featuredGuideSlugs, true));
        $healthProductGroups = collect(config('health-articles.seasonal-products'))->only($healthGuides->pluck('slug')->all());
        $healthProducts = $healthProductGroups->isEmpty()
            ? collect()
            : (clone $availableCards)
                ->whereIn('sku', $healthProductGroups->flatten()->unique()->values())->get()->keyBy('sku');
        $healthProductGroups = $healthProductGroups->map(fn (array $skus) => collect($skus)
            ->map(fn (string $sku) => $healthProducts->get($sku))->filter());

        $bannerDisk = Storage::disk('local');
        $homeSlides = HomeSlide::orderBy('slide')->get()
            ->filter(fn (HomeSlide $slide) => $bannerDisk->exists($slide->image_path))->keyBy('slide');

        return view('catalog.index', compact('products', 'promotion', 'categories', 'categoryCards', 'bestsellers', 'allRankedBySales',
            'offers', 'brands', 'articles', 'healthGuides', 'healthProductGroups', 'homeSlides'));
    }

    public function suggestions(Request $request)
    {
        $term = trim($request->string('q')->limit(80, '')->toString());
        if (mb_strlen($term) < 2) {
            return response()->json([]);
        }

        return response()->json($this->searchProducts($term, $this->matchHealthGuide($term))->with('photos')->orderBy('name')->limit(7)->get()->map(fn (Product $product) => [
            'name' => $product->name, 'url' => route('products.show', $product),
            'image' => $product->imageUrl(), 'type' => $product->product_type->label(),
        ]));
    }

    private function matchHealthGuide(string $term): ?Article
    {
        $key = Str::chopStart(Str::slug($term), 'benh-');
        if ($key === '') {
            return null;
        }

        $key = match ($key) {
            'cum' => 'cum-mua',
            'viem-nao-mo-cau' => 'viem-mang-nao-mo-cau',
            'sot-xuat-huyet-dengue' => 'sot-xuat-huyet',
            default => $key,
        };

        $articles = Article::where('published', true)->whereNotNull('topic')->get(['id', 'slug', 'topic']);

        return $articles->firstWhere('slug', $key)
            ?? $articles->first(fn (Article $article) => Str::slug($article->topic) === $key);
    }

    private function searchProducts(string $term, ?Article $guide): Builder
    {
        $query = Product::visibleInCatalog();
        if ($guide === null) {
            return $query->search($term);
        }

        $groups = config('health-articles.seasonal-products');

        return $query->where(fn (Builder $related) => $related->whereIn('sku', $groups[$guide->slug] ?? [])
            ->orWhere(fn (Builder $tagged) => $tagged->where('health_topic', $guide->topic)
                ->where('health_topic_source_url', '!=', '')));
    }

    public function show(Product $product)
    {
        $product->loadSellableStock();
        $product->load('category.parent', 'brand', 'photos');
        abort_if($product->photoUrls() === [] && auth()->user()?->role !== 'admin', 404);
        $related = Product::visibleInCatalog()->with('category', 'brand', 'photos')->withSellableStock()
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
