<header class="site-header">
    <div class="support-bar"><div class="container support-inner">
        <span>An tâm sức khỏe, trọn vẹn niềm tin.</span>
        <a href="{{ (!auth()->check() || auth()->user()->role === 'user') ? route('consultations.index') : route(auth()->user()->dashboardRoute()) }}"><i class="bi bi-headset"></i> Hỗ trợ từ dược sĩ</a>
    </div></div>
    <div class="container top-nav">
        @include('partials.wordmark', ['brandRoute' => route('home')])
        <form class="header-search" action="{{ route('products.index') }}" role="search" data-search="{{ route('products.suggestions') }}">
            <label class="visually-hidden" for="site-search">Tên thuốc, tên bệnh, hoạt chất hoặc mã sản phẩm</label>
            <input id="site-search" type="search" name="q" maxlength="100" value="{{ $term ?? '' }}" autocomplete="off" placeholder="Tìm thuốc, tên bệnh, hoạt chất, SKU">
            <button type="submit" aria-label="Tìm kiếm"><i class="bi bi-search"></i><span class="store-search-label">Tìm kiếm</span></button>
            <div class="search-suggestions" id="product-suggestions" hidden></div>
        </form>
        <nav class="nav-actions" aria-label="Tài khoản và giỏ hàng">
            @auth
                @include('partials.notification-menu')
                <a class="account-link" href="{{ route(auth()->user()->dashboardRoute()) }}"><i class="bi bi-person-circle"></i><span>Tài khoản</span></a>
                <form action="{{ route('logout') }}" method="post">@csrf<button class="link-button signout-icon" aria-label="Đăng xuất" title="Đăng xuất" type="submit"><i class="bi bi-box-arrow-right"></i></button></form>
            @else
                <a class="account-link" href="{{ route('login') }}"><i class="bi bi-person-circle"></i><span>Đăng nhập</span></a>
            @endauth
            @if (! auth()->check() || auth()->user()->role === 'user')
                <a class="cart-link" href="{{ route('cart.index') }}"><i class="bi bi-bag" aria-hidden="true"></i><span class="visually-hidden">Giỏ hàng, <span data-cart-count>{{ array_sum(session('cart', [])) }}</span> sản phẩm</span></a>
            @endif
        </nav>
    </div>
    <div class="store-category-bar">
        <div class="container store-navigation">
            <details class="mega-menu">
                <summary><i class="bi bi-grid"></i> Danh mục <i class="bi bi-chevron-down"></i></summary>
                <nav class="mega-content" aria-label="Danh mục toàn bộ">
                    @foreach ($menuCategories as $parent)
                        <div>
                            <a class="mega-parent" href="{{ route('products.index', ['category' => $parent->id]) }}">{{ $parent->name }}</a>
                            @foreach ($parent->children as $child)
                                <a href="{{ route('products.index', ['category' => $child->id]) }}">{{ $child->name }}</a>
                            @endforeach
                        </div>
                    @endforeach
                </nav>
            </details>
            <nav class="store-category-nav" aria-label="Khu vực mua hàng">
                <a href="{{ route('products.index', ['type' => 'otc']) }}">Thuốc không kê đơn</a>
                <a href="{{ route('products.index', ['type' => 'non_drug']) }}">Chăm sóc cá nhân</a>
                <a href="{{ route('products.index', ['offer' => 1]) }}">Khuyến mãi</a>
                <a href="{{ route('articles.index') }}" @if (request()->routeIs('articles.*')) aria-current="{{ request()->routeIs('articles.index') ? 'page' : 'location' }}" @endif>Góc sức khỏe</a>
            </nav>
        </div>
    </div>
</header>
