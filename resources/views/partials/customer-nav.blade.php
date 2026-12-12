@php
    $links = [
        ['user.dashboard', ['user.dashboard'], 'house-door', 'Tổng quan'],
        ['profile.show', ['profile.*'], 'person', 'Hồ sơ cá nhân'],
        ['orders.index', ['orders.*'], 'receipt', 'Đơn hàng của tôi'],
        ['consultations.index', ['consultations.index', 'consultations.show'], 'chat-dots', 'Lịch sử tư vấn'],
        ['consultations.create', ['consultations.create'], 'file-earmark-medical', 'Gửi đơn thuốc'],
        ['cart.index', ['cart.index', 'checkout'], 'bag', 'Giỏ hàng'],
        ['products.index', [], 'grid', 'Xem sản phẩm'],
    ];
@endphp

<aside class="customer-sidebar">
    <button class="customer-menu-toggle d-md-none" type="button" data-bs-toggle="collapse" data-bs-target="#customer-menu" aria-expanded="false" aria-controls="customer-menu">
        <i class="bi bi-list" aria-hidden="true"></i>
        <span>Menu tài khoản</span>
        <i class="bi bi-chevron-down" aria-hidden="true"></i>
    </button>
    <div id="customer-menu" class="collapse d-md-block">
        <div class="customer-identity">
            <span class="customer-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
            <div>
                <span class="customer-identity-caption">Tài khoản khách hàng</span>
                <strong>{{ auth()->user()->name }}</strong>
            </div>
        </div>
        <nav class="customer-nav" aria-label="Điều hướng tài khoản khách hàng">
            @foreach ($links as [$route, $activeRoutes, $icon, $label])
                <a href="{{ route($route) }}" @if (request()->routeIs(...$activeRoutes)) aria-current="page" @endif>
                    <i class="bi bi-{{ $icon }}" aria-hidden="true"></i>
                    <span>{{ $label }}</span>
                    @if ($route === 'cart.index')
                        <span class="cart-badge ms-auto" data-cart-count>{{ array_sum(session('cart', [])) }}</span>
                    @endif
                </a>
            @endforeach
        </nav>
    </div>
</aside>
