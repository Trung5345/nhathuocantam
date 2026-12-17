@extends('layout')
@section('title', 'Danh mục sản phẩm · An Tâm')
@section('content')
<nav class="store-breadcrumb" aria-label="Đường dẫn">
    <a href="{{ route('home') }}">Trang chủ</a>
    <a href="{{ route('products.index') }}">Sản phẩm</a>
    @if ($activeCategory)<span>{{ $activeCategory->name }}</span>@endif
</nav>
<div class="catalog-layout">
    <aside class="catalog-filters-panel">
      <details class="catalog-filter-disclosure" data-catalog-filters open>
        <summary><i class="bi bi-sliders"></i> Bộ lọc <i class="bi bi-chevron-down"></i></summary>
        <form id="catalog-filter" method="get" action="{{ route('products.index') }}" class="d-grid gap-2">
            @if ($term !== '')<input type="hidden" name="q" value="{{ $term }}">@endif
            @if ($offer)<input type="hidden" name="offer" value="1">@endif
            @if ($topic)<input type="hidden" name="topic" value="{{ $topic }}">@endif
            <div><label class="form-label" for="catalog-category">Danh mục</label><select class="form-select" id="catalog-category" name="category"><option value="">Tất cả</option>@foreach ($categories as $item)<option value="{{ $item->id }}" @selected($item->id === $category)>{{ $item->name }}</option>@endforeach</select></div>
            <div><label class="form-label" for="catalog-type">Phân loại</label><select class="form-select" id="catalog-type" name="type"><option value="">Tất cả</option>@foreach (\App\Enums\ProductType::cases() as $productType)<option value="{{ $productType->value }}" @selected($productType === $type)>{{ $productType->label() }}</option>@endforeach</select></div>
            <div class="catalog-filter-group" data-price-filter>
                @php($customRange = $minimum !== null || $maximum !== null)
                <label class="form-label" for="catalog-price-range">Khoảng giá</label>
                <select class="form-select" id="catalog-price-range" name="price_range">
                    <option value="" @selected(! $customRange && $priceRange === '')>Tất cả mức giá</option>
                    @foreach ($priceRanges as $key => [, , $label])
                        <option value="{{ $key }}" @selected(! $customRange && $priceRange === $key)>{{ $label }}</option>
                    @endforeach
                    <option value="custom" @selected($customRange)>Nhập khoảng giá</option>
                </select>
                <div class="catalog-price-inputs">
                    <label class="visually-hidden" for="catalog-min">Giá tối thiểu (đ)</label>
                    <input class="form-control" type="number" inputmode="numeric" min="0" max="100000000" placeholder="Từ (đ)" id="catalog-min" name="min" value="{{ $minimum }}" @if ($priceError) aria-describedby="catalog-price-error" aria-invalid="true" @endif>
                    <label class="visually-hidden" for="catalog-max">Giá tối đa (đ)</label>
                    <input class="form-control" type="number" inputmode="numeric" min="0" max="100000000" placeholder="Đến (đ)" id="catalog-max" name="max" value="{{ $maximum }}" @if ($priceError) aria-describedby="catalog-price-error" aria-invalid="true" @endif>
                </div>
                @if ($priceError)
                    <p class="text-danger small mb-0 mt-2" id="catalog-price-error">Giá tối đa phải lớn hơn hoặc bằng giá tối thiểu.</p>
                @endif
            </div>
            @if ($brands->isNotEmpty())
                <details class="catalog-filter-group catalog-brand-disclosure" data-brand-filter>
                    <summary class="form-select">Thương hiệu @if ($brandIds !== [])<span>({{ count($brandIds) }} đã chọn)</span>@endif</summary>
                    <label class="visually-hidden" for="catalog-brand-search">Tìm thương hiệu</label>
                    <input class="form-control catalog-brand-search" id="catalog-brand-search" type="search" placeholder="Nhập tên thương hiệu" autocomplete="off" hidden>
                    <div class="catalog-filter-options catalog-brand-options" id="catalog-brand-options">
                        @foreach ($brands as $item)
                            <label class="catalog-filter-option" data-brand-name="{{ $item->name }}">
                                <input class="form-check-input" type="checkbox" name="brand[]" value="{{ $item->id }}" @checked(in_array($item->id, $brandIds, true))>
                                <span>{{ $item->name }}</span>
                                <small class="catalog-brand-count">{{ $brandCounts->get($item->id, 0) }}<span class="visually-hidden"> sản phẩm phù hợp</span></small>
                            </label>
                        @endforeach
                    </div>
                    <p class="small text-muted mb-0" data-brand-empty role="status" hidden>Không tìm thấy thương hiệu.</p>
                    <button type="button" class="btn btn-sm btn-link catalog-brand-more" data-brand-more aria-controls="catalog-brand-options" aria-expanded="false" hidden>Xem thêm</button>
                </details>
            @endif
            <div class="catalog-filter-actions">
                <button class="btn btn-shop" type="submit" data-filter-submit>Áp dụng bộ lọc</button>
                <a href="{{ route('products.index', array_filter(['q' => $term, 'topic' => $topic, 'offer' => $offer ? 1 : null], fn ($value) => $value !== '' && $value !== null)) }}">Xóa bộ lọc</a>
            </div>
        </form>
      </details>
    </aside>
    <section class="catalog-results" aria-labelledby="catalog-title">
        <div class="section-heading">
            <div>
                <h1 id="catalog-title">{{ $healthGuide ? 'Sản phẩm liên quan đến '.$healthGuide->topic : ($term !== '' ? 'Kết quả tìm kiếm' : ($activeCategory?->name ?? ($topic ?: ($offer ? 'Sản phẩm khuyến mãi' : 'Danh mục sản phẩm')))) }}</h1>
                <p>{{ $products->total() }} sản phẩm @if ($term !== '') cho “{{ $term }}” @endif</p>
            </div>
            <label class="d-flex align-items-center gap-2">Sắp xếp
                <select name="sort" form="catalog-filter" class="form-select" data-catalog-sort>
                    @foreach (['' => 'Mới nhất','price-asc' => 'Giá tăng dần','price-desc' => 'Giá giảm dần','name' => 'Tên A–Z'] as $value=>$label)
                        <option value="{{ $value }}" @selected($sort === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
        </div>
        @if ($healthGuide)
            <p><a href="{{ route('articles.show', $healthGuide->slug) }}">Đọc bài viết về {{ $healthGuide->topic }}</a></p>
        @elseif ($topic)
            <p><a href="{{ route('articles.index', ['topic' => $topic]) }}">Đọc bài viết về {{ $topic }}</a></p>
        @endif
        <div class="product-grid">
            @forelse ($products as $product)
                @include('catalog.card')
            @empty
                <p class="empty-state">Không tìm thấy sản phẩm phù hợp.</p>
            @endforelse
        </div>
        <div class="mt-4">{{ $products->links('pagination::bootstrap-5') }}</div>
    </section>
</div>
@endsection
