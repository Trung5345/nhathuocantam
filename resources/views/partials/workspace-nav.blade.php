@php
    $items = match ($workspaceRole) {
        'admin' => [
            ['admin.dashboard','admin.dashboard','speedometer2','Tổng quan'],
            ['admin.categories.index','admin.categories.*','grid','Danh mục'],
            ['admin.products.index','admin.products.*','capsule','Sản phẩm'],
            ['admin.brands.index','admin.brands.*','patch-check','Thương hiệu'],
            ['admin.suppliers.index','admin.suppliers.*','truck','Nhà cung cấp'],
            ['admin.accounts.index','admin.accounts.*','people','Tài khoản & phân quyền'],
            ['admin.orders.index','admin.orders.*','receipt','Đơn hàng'],
            ['admin.inventory.index','admin.inventory.*','boxes','Quản lý kho'],
            ['admin.promotions.index','admin.promotions.*','tags','Khuyến mãi'],
            ['admin.articles.index','admin.articles.*','journal-text','Bài viết'],
            ['admin.report','admin.report','graph-up','Báo cáo doanh thu'],
        ],
        'pharmacist' => [
            ['pharmacist.dashboard','pharmacist.dashboard','speedometer2','Tổng quan'],
            ['pharmacist.consultations.index','pharmacist.consultations.*','clipboard2-pulse','Đơn thuốc & tư vấn'],
            ['pharmacist.catalog.index','pharmacist.catalog.*','search','Tra cứu thuốc'],
        ],
        default => [
            ['staff.dashboard','staff.dashboard','speedometer2','Tổng quan'],
            ['staff.orders.index','staff.orders.*','receipt','Đơn hàng'],
            ['staff.inventory.index','staff.inventory.*','boxes','Kho & số lô'],
            ['staff.returns.index','staff.returns.*','arrow-return-left','Đổi trả'],
        ],
    };
@endphp
<nav class="workspace-nav" aria-label="Điều hướng {{ auth()->user()->roleLabel() }}">
    @foreach ($items as [$destination, $pattern, $icon, $label])
        <a href="{{ route($destination) }}" @if (request()->routeIs($pattern)) aria-current="page" @endif><i class="bi bi-{{ $icon }}" aria-hidden="true"></i>{{ $label }}</a>
    @endforeach
    <a href="{{ route('profile.show') }}" @if (request()->routeIs('profile.*')) aria-current="page" @endif><i class="bi bi-person" aria-hidden="true"></i>Hồ sơ cá nhân</a>
    <a href="{{ route('home') }}"><i class="bi bi-shop" aria-hidden="true"></i>Xem cửa hàng</a>
</nav>
