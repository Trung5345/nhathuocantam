@extends('layout')
@section('content')
@php
    $hasOffers = $offers->isNotEmpty();
    [$consultationRoute, $consultationLabel] = match (auth()->user()?->role) {
        null, 'user' => ['consultations.create', 'Gửi yêu cầu tư vấn'],
        'pharmacist' => ['pharmacist.consultations.index', 'Mở danh sách tư vấn'],
        default => [auth()->user()->dashboardRoute(), 'Về bảng điều khiển'],
    };
@endphp
<section class="store-spotlight" aria-labelledby="store-heading">
    <div id="campaign-carousel" class="carousel slide campaign-carousel" data-bs-interval="2000">
        <button type="button" class="campaign-rotation" data-campaign-rotation aria-label="Tự chuyển banner" aria-pressed="false" hidden>
            <i class="bi bi-play-fill" aria-hidden="true"></i>
        </button>
        <div class="carousel-indicators">
            @foreach (['Giới thiệu An Tâm', 'Mua hàng và ưu đãi', 'Tư vấn đơn thuốc'] as $slide => $label)
                <button type="button" data-bs-target="#campaign-carousel" data-bs-slide-to="{{ $slide }}"
                    @class(['active' => $loop->first]) aria-label="{{ $label }}" @if ($loop->first) aria-current="true" @endif></button>
            @endforeach
        </div>
        <div class="carousel-inner">
            <div class="carousel-item active">
                <div class="campaign campaign-main">
                    <div class="campaign-copy">
                        <div class="campaign-tag"><i class="bi bi-heart-pulse"></i> Nhà thuốc An Tâm</div>
                        <h1 id="store-heading">An tâm sức khỏe,<br>trọn vẹn niềm tin.</h1>
                        <p>Thuốc không kê đơn và sản phẩm chăm sóc sức khỏe cho cả gia đình.</p>
                        <a class="btn campaign-button" href="{{ route('products.index') }}">Khám phá sản phẩm</a>
                    </div>
                </div>
            </div>
            <div class="carousel-item">
                <div class="campaign campaign-offer">
                    <div class="campaign-copy">
                        @if ($promotion)
                            <h2>Giảm {{ $promotion->discount_percent }}% đơn hàng</h2>
                            <p>Nhập mã <strong>{{ $promotion->code }}</strong> ở bước đặt hàng để xem số tiền được giảm.</p>
                        @elseif ($hasOffers)
                            <h2>Ưu đãi khi mua hàng</h2>
                            <p>Xem các sản phẩm đang có giá ưu đãi trên An Tâm.</p>
                        @else
                            <h2>Thanh toán khi nhận hàng</h2>
                            <p>Thêm sản phẩm vào giỏ, chọn địa chỉ giao hàng và đặt COD.</p>
                        @endif
                        <a class="btn campaign-button" href="{{ route('products.index', $hasOffers ? ['offer' => 1] : []) }}">{{ $hasOffers ? 'Xem ưu đãi' : 'Xem sản phẩm' }}</a>
                    </div>
                </div>
            </div>
            <div class="carousel-item">
                <div class="campaign campaign-care">
                    <div class="campaign-copy">
                        <h2>Tư vấn đơn thuốc</h2>
                        <p>Gửi ảnh hoặc PDF đơn thuốc và xem phản hồi của dược sĩ trong tài khoản.</p>
                        <a class="btn campaign-button" href="{{ route($consultationRoute) }}">{{ $consultationLabel }}</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="spotlight-actions">
        <a class="side-campaign side-offer" href="{{ route('products.index', ['offer' => 1]) }}"><i class="bi bi-ticket-perforated"></i><strong>{{ $promotion ? 'Giảm '.$promotion->discount_percent.'%' : 'Ưu đãi An Tâm' }}</strong><span>{{ $promotion ? 'Mã '.$promotion->code.' · Đến '.$promotion->ends_on->format('d/m') : 'Xem chương trình khuyến mãi' }}</span></a>
        <a class="side-campaign side-care" href="{{ (!auth()->check() || auth()->user()->role === 'user') ? route('consultations.index') : route(auth()->user()->dashboardRoute()) }}"><i class="bi bi-chat-heart"></i><strong>Tư vấn dược sĩ</strong><span>Gửi câu hỏi và xem phản hồi</span></a>
    </div>
</section>

<nav class="shop-quick" aria-label="Truy cập nhanh">
    @foreach ([
        ['capsule', 'Mua thuốc', route('products.index')],
        ['chat-dots', 'Tư vấn dược sĩ', (!auth()->check() || auth()->user()->role === 'user') ? route('consultations.index') : route(auth()->user()->dashboardRoute())],
        ['file-earmark-medical', 'Gửi đơn thuốc', (!auth()->check() || auth()->user()->role === 'user') ? route('consultations.create') : route(auth()->user()->dashboardRoute())],
        ['box-seam', 'Tra cứu đơn hàng', (!auth()->check() || auth()->user()->role === 'user') ? route('orders.index') : route(auth()->user()->dashboardRoute())],
    ] as [$icon,$label,$url])
        <a href="{{ $url }}"><i class="bi bi-{{ $icon }}"></i><span>{{ $label }}</span></a>
    @endforeach
</nav>

<section class="store-section section-surface">
    <div class="section-heading"><h2>Danh mục nổi bật</h2><a href="{{ route('products.index') }}">Xem tất cả <i class="bi bi-chevron-right"></i></a></div>
    <div class="category-showcase">
        @foreach ($categoryCards as $item)
            <a href="{{ route('products.index', ['category' => $item->id]) }}">
                <span class="category-picture palette-{{ $loop->index % 4 }}">
                    @if ($item->products->isNotEmpty())
                        @include('catalog.image', ['product' => $item->products->first()])
                    @else
                        <i class="bi bi-{{ ['capsule','heart-pulse','bandaid','droplet'][$loop->index % 4] }}" aria-hidden="true"></i>
                    @endif
                </span>
                <strong>{{ $item->name }}</strong><small>{{ $item->products_count }} sản phẩm</small>
            </a>
        @endforeach
    </div>
</section>

@if ($topics->isNotEmpty())
<section class="store-section">
    <div class="section-heading"><h2>Chăm sóc theo nhóm bệnh lý</h2></div>
    <div class="topics-grid">
        @foreach ($topics as $topic)
            <a href="{{ route('products.index', ['topic' => $topic]) }}"><i class="bi bi-{{ ['heart-pulse','droplet','lungs','activity'][$loop->index % 4] }}"></i><strong>{{ $topic }}</strong></a>
        @endforeach
    </div>
</section>
@endif

@if ($bestsellers->isNotEmpty())
<section class="store-section">
    <div class="section-heading"><h2>{{ $allRankedBySales ? 'Sản phẩm bán chạy' : 'Sản phẩm nổi bật' }}</h2><a href="{{ route('products.index') }}">Xem danh mục <i class="bi bi-chevron-right"></i></a></div>
    <div class="product-grid">@foreach ($bestsellers as $product) @include('catalog.card') @endforeach</div>
</section>
@endif

<section class="store-section deals-surface">
    <div class="section-heading"><div><h2><i class="bi bi-lightning-charge-fill"></i> Sản phẩm khuyến mãi</h2>@if ($promotion)<p>{{ $promotion->name }} · Dùng mã <strong>{{ $promotion->code }}</strong> khi đặt hàng.</p>@endif</div><a href="{{ route('products.index', ['offer' => 1]) }}">Tất cả ưu đãi <i class="bi bi-chevron-right"></i></a></div>
    @if ($offers->isEmpty())<p class="mb-0">Hiện chưa có ưu đãi đang áp dụng.</p>@else
        <div class="product-grid">@foreach ($offers as $product) @include('catalog.card') @endforeach</div>
    @endif
</section>

<section class="store-section" id="san-pham">
    <div class="section-heading"><h2>Sản phẩm mới</h2><a href="{{ route('products.index') }}">Xem danh mục <i class="bi bi-chevron-right"></i></a></div>
    <div class="product-grid">
        @forelse ($products as $product) @include('catalog.card') @empty <p class="empty-state">Chưa có sản phẩm.</p> @endforelse
    </div>
    <div class="mt-3">{{ $products->links('pagination::bootstrap-5') }}</div>
</section>

@if ($brands->isNotEmpty())
<section class="store-section section-surface"><div class="section-heading"><h2>Thương hiệu nổi bật</h2></div>
    <div class="brand-grid">@foreach ($brands as $brand)<a href="{{ route('products.index', ['brand' => $brand->id]) }}">{{ $brand->name }}</a>@endforeach</div>
</section>
@endif
@if ($articles->isNotEmpty())
<section class="store-section"><div class="section-heading"><h2>Góc sức khỏe</h2><a href="{{ route('articles.index') }}">Xem bài viết <i class="bi bi-chevron-right"></i></a></div>
    <div class="editorial-grid">@foreach ($articles as $article) @include('articles.card') @endforeach</div>
</section>
@endif
@endsection
