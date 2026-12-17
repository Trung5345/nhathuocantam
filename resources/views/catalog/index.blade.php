@extends('layout')
@section('content')
@php
    $hasOffers = $offers->isNotEmpty();
    [$consultationRoute, $consultationLabel] = match (auth()->user()?->role) {
        null, 'user' => ['consultations.create', 'Gửi yêu cầu tư vấn'],
        'pharmacist' => ['pharmacist.consultations.index', 'Mở danh sách tư vấn'],
        default => [auth()->user()->dashboardRoute(), 'Về bảng điều khiển'],
    };
    $pharmacistSupportUrl = ! auth()->check() || auth()->user()->role === 'user'
        ? route('consultations.index')
        : route(auth()->user()->dashboardRoute());
    $medicineUrl = route('products.index', ['type' => 'otc']);
    $deviceCategory = $categories->firstWhere('name', 'Thiết bị & vật tư y tế');
    $devicesUrl = route('products.index', $deviceCategory ? ['category' => $deviceCategory->id] : ['type' => 'non_drug']);
    $personalCareCategory = $categories->firstWhere('name', 'Chăm sóc cá nhân');
    $personalCareUrl = route('products.index', $personalCareCategory ? ['category' => $personalCareCategory->id] : ['type' => 'non_drug']);
    $offersUrl = route('products.index', $hasOffers ? ['offer' => 1] : []);
    $primarySlides = $homeSlides->where('carousel', 'primary');
    $secondarySlides = $homeSlides->where('carousel', 'secondary');
@endphp
<section class="store-spotlight" aria-label="Giới thiệu và ưu đãi An Tâm">
    <div id="campaign-carousel" class="carousel slide campaign-carousel campaign-primary"
        data-bs-interval="false" data-bs-wrap="true" role="region" aria-label="Giới thiệu nhà thuốc">
        @include('catalog.campaign-controls', [
            'carouselId' => 'campaign-carousel',
            'slideLabels' => array_merge(['Giới thiệu An Tâm', 'Tư vấn đơn thuốc'], $primarySlides->pluck('title')->all()),
            'showRotation' => false,
        ])
        <div class="carousel-inner">
            <div class="carousel-item active">
                @if ($homeSlides->has('gioi-thieu'))
                    <h1 id="store-heading" class="visually-hidden">Nhà thuốc An Tâm</h1>
                    @include('catalog.campaign-artwork', ['slideKey' => 'gioi-thieu', 'label' => 'Khám phá sản phẩm An Tâm', 'url' => route('products.index')])
                @else
                    <div class="campaign campaign-main">
                        <div class="campaign-copy">
                            <div class="campaign-tag"><i class="bi bi-heart-pulse"></i> Nhà thuốc An Tâm</div>
                            <h1 id="store-heading">An tâm sức khỏe,<br>trọn vẹn niềm tin.</h1>
                            <p>Thuốc không kê đơn và sản phẩm chăm sóc sức khỏe cho cả gia đình.</p>
                            <a class="btn campaign-button" href="{{ route('products.index') }}">Khám phá sản phẩm</a>
                        </div>
                    </div>
                @endif
            </div>
            <div class="carousel-item">
                @if ($homeSlides->has('tu-van-don-thuoc'))
                    @include('catalog.campaign-artwork', ['slideKey' => 'tu-van-don-thuoc', 'label' => $consultationLabel, 'url' => route($consultationRoute)])
                @else
                    <div class="campaign campaign-care">
                        <div class="campaign-copy">
                            <h2>Tư vấn đơn thuốc</h2>
                            <p>Gửi ảnh hoặc PDF đơn thuốc và xem phản hồi của dược sĩ trong tài khoản.</p>
                            <a class="btn campaign-button" href="{{ route($consultationRoute) }}">{{ $consultationLabel }}</a>
                        </div>
                    </div>
                @endif
            </div>
            @foreach ($primarySlides as $slide)
                <div class="carousel-item">
                    @include('catalog.campaign-artwork', ['slideKey' => $slide->slide, 'label' => $slide->title])
                </div>
            @endforeach
        </div>
    </div>
    <div class="campaign-featured">
        <div id="offer-carousel" class="carousel slide campaign-carousel campaign-secondary" data-campaign-carousel
            data-bs-interval="2000" data-bs-wrap="true" role="region" aria-label="Ưu đãi và thiết bị y tế">
            @include('catalog.campaign-controls', [
                'carouselId' => 'offer-carousel',
                'slideLabels' => array_merge(['Mua hàng và ưu đãi', 'Thiết bị theo dõi sức khỏe'], $secondarySlides->pluck('title')->all()),
            ])
            <div class="carousel-inner">
                <div class="carousel-item active">
                    @if ($homeSlides->has('uu-dai'))
                        @include('catalog.campaign-artwork', ['slideKey' => 'uu-dai', 'label' => $hasOffers ? 'Xem ưu đãi' : 'Xem sản phẩm', 'url' => $offersUrl])
                    @else
                        <div class="campaign campaign-offer">
                            <div class="campaign-copy">
                                @if ($promotion)
                                    <h2>Giảm {{ $promotion->discount_percent }}% đơn hàng</h2>
                                    <p>Mã <strong>{{ $promotion->code }}</strong> · Đến {{ $promotion->ends_on->format('d/m') }}</p>
                                @elseif ($hasOffers)
                                    <h2>Ưu đãi khi mua hàng</h2>
                                    <p>Xem các sản phẩm đang có giá ưu đãi trên An Tâm.</p>
                                @else
                                    <h2>Thanh toán khi nhận hàng</h2>
                                    <p>Chọn địa chỉ giao hàng và đặt COD.</p>
                                @endif
                                <a class="btn campaign-button" href="{{ $offersUrl }}">{{ $hasOffers ? 'Xem ưu đãi' : 'Xem sản phẩm' }}</a>
                            </div>
                        </div>
                    @endif
                </div>
                <div class="carousel-item">
                    @if ($homeSlides->has('theo-doi-suc-khoe'))
                        @include('catalog.campaign-artwork', ['slideKey' => 'theo-doi-suc-khoe', 'label' => 'Xem thiết bị y tế', 'url' => $devicesUrl])
                    @else
                        <div class="campaign campaign-devices">
                            <div class="campaign-copy">
                                <h2>Theo dõi sức khỏe tại nhà</h2>
                                <p>Máy đo huyết áp, nhiệt kế và vật tư sơ cứu.</p>
                                <a class="btn campaign-button" href="{{ $devicesUrl }}">Xem thiết bị y tế</a>
                            </div>
                        </div>
                    @endif
                </div>
                @foreach ($secondarySlides as $slide)
                    <div class="carousel-item">
                        @include('catalog.campaign-artwork', ['slideKey' => $slide->slide, 'label' => $slide->title])
                    </div>
                @endforeach
            </div>
        </div>
        <div class="spotlight-actions">
            <a class="side-campaign side-care" href="{{ $pharmacistSupportUrl }}">
                <strong>Tư vấn dược sĩ</strong><span>Gửi câu hỏi và xem phản hồi</span>
            </a>
            <a class="side-campaign side-health" href="{{ route('articles.index') }}">
                <strong>Góc sức khỏe</strong><span>Xem bài viết</span>
            </a>
        </div>
    </div>
    <nav class="shop-quick" aria-label="Truy cập nhanh">
        @foreach ([
            ['category-prescription.webp', 'Mua thuốc', $medicineUrl],
            ['campaign-care.webp', 'Tư vấn dược sĩ', $pharmacistSupportUrl],
            ['quick-prescription.webp', 'Gửi đơn thuốc', (!auth()->check() || auth()->user()->role === 'user') ? route('consultations.create') : route(auth()->user()->dashboardRoute())],
            ['quick-delivery.webp', 'Tra cứu đơn hàng', (!auth()->check() || auth()->user()->role === 'user') ? route('orders.index') : route(auth()->user()->dashboardRoute())],
            ['category-devices.webp', 'Thiết bị y tế', $devicesUrl],
            ['campaign-offer.webp', 'Chăm sóc cá nhân', $personalCareUrl],
        ] as [$photo, $label, $url])
            <a href="{{ $url }}">
                <img src="{{ asset('images/'.$photo) }}" alt="" width="48" height="48">
                <span>{{ $label }}</span>
            </a>
        @endforeach
    </nav>
</section>

<div class="home-collections">
    <section class="store-section">
        <div class="section-heading">
            <h2 class="featured-category-heading"><i class="bi bi-award-fill" aria-hidden="true"></i> Danh mục nổi bật</h2>
            <a href="{{ route('products.index') }}">Xem tất cả <i class="bi bi-chevron-right" aria-hidden="true"></i></a>
        </div>
        <div class="category-showcase">
            @foreach ($categoryCards as $item)
                @php($icon = match ($item->name) {
                    'Thuốc không kê đơn' => 'capsule',
                    'Thuốc kê đơn' => 'clipboard2-plus-fill',
                    'Chăm sóc da' => 'droplet-fill',
                    'Chống nắng' => 'sun-fill',
                    'Chăm sóc cơ thể' => 'moisture',
                    'Chăm sóc răng miệng' => 'emoji-smile-fill',
                    'Chăm sóc tóc' => 'scissors',
                    'Chăm sóc cá nhân' => 'person-fill',
                    'Thiết bị & vật tư y tế' => 'clipboard2-pulse-fill',
                    'Máy đo huyết áp' => 'heart-pulse-fill',
                    'Nhiệt kế' => 'thermometer-half',
                    'Băng gạc & sơ cứu' => 'bandaid-fill',
                    'Khẩu trang' => 'shield-plus',
                    'Vitamin tổng hợp' => 'plus-circle-fill',
                    'Canxi & khoáng chất' => 'basket2-fill',
                    'Vitamin đơn chất', 'Vitamin & khoáng chất' => 'capsule-pill',
                    default => 'grid-fill',
                })
                <a href="{{ route('products.index', ['category' => $item->id]) }}">
                    <span class="category-icon" aria-hidden="true"><i class="bi bi-{{ $icon }}"></i></span>
                    <strong>{{ $item->name }}</strong><small>{{ $item->products_count }} sản phẩm</small>
                </a>
            @endforeach
        </div>
    </section>

    @if ($brands->isNotEmpty())
    <section class="store-section">
        <div class="section-heading"><h2>Thương hiệu nổi bật</h2></div>
        <div class="brand-grid">
            @foreach ($brands as $brand)
                @php($brandPhoto = $brand->products->first()?->photoUrls()[0] ?? null)
                <a href="{{ route('products.index', ['brand' => $brand->id]) }}">
                    @if ($brandPhoto)
                        <img src="{{ $brandPhoto }}" alt="" loading="lazy" width="160" height="160">
                    @endif
                    <strong>{{ $brand->name }}</strong>
                    <small>{{ $brand->products_count }} sản phẩm</small>
                </a>
            @endforeach
        </div>
    </section>
    @endif

    <section class="store-section home-deals">
        <div class="section-heading">
            <h2>Sản phẩm khuyến mãi</h2>
            <a href="{{ route('products.index', ['offer' => 1]) }}">Tất cả ưu đãi <i class="bi bi-chevron-right"></i></a>
        </div>
        <div @class(['home-deals-content', 'home-deals-with-promotion' => $promotion && $hasOffers])>
            @if ($promotion)
                <div class="home-deals-promotion">
                    <p class="home-deals-discount">Giảm {{ $promotion->discount_percent }}%</p>
                    <h3>{{ $promotion->name }}</h3>
                    <p>Dùng mã <strong>{{ $promotion->code }}</strong> khi đặt hàng.</p>
                </div>
            @endif
            @if ($hasOffers)
                <div class="product-grid">
                    @foreach ($offers as $product)
                        @include('catalog.card')
                    @endforeach
                </div>
            @else
                <p class="home-deals-empty">Hiện chưa có sản phẩm ưu đãi còn hàng.</p>
            @endif
        </div>
    </section>

    @if ($bestsellers->isNotEmpty())
    <section class="store-section">
        <div class="section-heading"><h2>{{ $allRankedBySales ? 'Sản phẩm bán chạy' : 'Sản phẩm nổi bật' }}</h2><a href="{{ route('products.index') }}">Xem danh mục <i class="bi bi-chevron-right"></i></a></div>
        <div class="product-grid">@foreach ($bestsellers as $product) @include('catalog.card') @endforeach</div>
    </section>
    @endif

    <section class="store-section" id="san-pham">
        <div class="section-heading"><h2>Sản phẩm mới</h2><a href="{{ route('products.index') }}">Xem danh mục <i class="bi bi-chevron-right"></i></a></div>
        <div class="product-grid">
            @forelse ($products as $product) @include('catalog.card') @empty <p class="empty-state">Hiện chưa có sản phẩm mới còn hàng.</p> @endforelse
        </div>
    </section>

    @if ($healthGuides->isNotEmpty() || $articles->isNotEmpty())
    <section class="store-section" id="goc-suc-khoe" aria-labelledby="home-health-title">
        <div class="section-heading">
            <h2 id="home-health-title">Góc sức khỏe</h2>
            <a href="{{ route('articles.index') }}">Tất cả bài viết <i class="bi bi-chevron-right" aria-hidden="true"></i></a>
        </div>
        @if ($healthGuides->isNotEmpty())
            <div class="home-health">
                <div class="nav home-health-tabs" role="tablist" aria-label="Chủ đề sức khỏe">
                    @foreach ($healthGuides as $guide)
                        <button type="button" @class(['active' => $loop->first]) id="health-tab-{{ $loop->index }}"
                            role="tab" data-bs-toggle="tab" data-bs-target="#health-panel-{{ $loop->index }}"
                            aria-controls="health-panel-{{ $loop->index }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}">{{ $guide->topic ?: $guide->title }}</button>
                    @endforeach
                </div>
                <div class="tab-content">
                    @foreach ($healthGuides as $guide)
                        <div @class(['tab-pane', 'active' => $loop->first]) id="health-panel-{{ $loop->index }}" role="tabpanel" aria-labelledby="health-tab-{{ $loop->index }}">
                            <div class="home-health-panel">
                                <div class="home-health-summary">
                                    <h3>{{ $guide->title }}</h3>
                                    @if ($guide->excerpt)<p>{{ $guide->excerpt }}</p>@endif
                                    <a class="btn btn-shop" href="{{ route('articles.show', $guide->slug) }}">Khám phá ngay giải pháp <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                                </div>
                                <div class="home-health-products">
                                    <h4>{{ $guide->slug === 'viem-mang-nao-mo-cau' ? 'Dụng cụ theo dõi thân nhiệt' : 'Sản phẩm liên quan' }}</h4>
                                    <div class="product-grid">
                                        @forelse ($healthProductGroups->get($guide->slug, []) as $relatedProduct)
                                            @include('catalog.card', [
                                                'product' => $relatedProduct,
                                                'guidePreview' => config('health-articles.product-previews.'.$relatedProduct->sku),
                                            ])
                                        @empty
                                            <p class="home-health-products-empty">Hiện chưa có sản phẩm còn hàng cho chủ đề này.</p>
                                        @endforelse
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
        @if ($articles->isNotEmpty())
            <div class="editorial-grid home-health-news">
                @foreach ($articles as $article)
                    @include('articles.card')
                @endforeach
            </div>
        @endif
    </section>
    @endif
</div>
@endsection
