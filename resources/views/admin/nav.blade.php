<nav class="workspace-nav" aria-label="Quản trị">
    @foreach ([
        ['admin.dashboard', 'admin.dashboard', '▦', 'Tổng quan'],
        ['admin.products.index', 'admin.products.*', '▤', 'Sản phẩm'],
        ['admin.categories.index', 'admin.categories.*', '◫', 'Danh mục'],
        ['admin.accounts.index', 'admin.accounts.*', '◎', 'Tài khoản'],
        ['admin.promotions.index', 'admin.promotions.*', '✦', 'Khuyến mãi'],
    ] as [$destination, $pattern, $icon, $label])
        <a href="{{ route($destination) }}" @if (request()->routeIs($pattern)) aria-current="page" @endif>
            <span aria-hidden="true">{{ $icon }}</span>{{ $label }}
        </a>
    @endforeach
    <a class="workspace-store-link" href="{{ route('home') }}"><span aria-hidden="true">⌂</span>Xem cửa hàng</a>
</nav>
