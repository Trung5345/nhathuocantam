<header class="workspace-header">
    <div class="workspace-context">
        <details class="workspace-menu">
            <summary aria-label="Mở menu"><i class="bi bi-list"></i></summary>
            @include('partials.workspace-nav')
        </details>
        <a class="workspace-home" href="{{ route(auth()->user()->dashboardRoute()) }}">{{ auth()->user()->roleLabel() }} · An Tâm</a>
    </div>
    @if ($workspaceRole === 'admin')
        <a class="btn btn-shop workspace-add-product" href="{{ route('admin.products.create') }}"><i class="bi bi-plus-lg" aria-hidden="true"></i> Thêm sản phẩm</a>
    @endif
    @php($searchRoute = match ($workspaceRole) { 'admin' => 'admin.products.index', 'pharmacist' => 'pharmacist.catalog.index', default => 'staff.orders.index' })
    <form class="header-search workspace-search" action="{{ route($searchRoute) }}" role="search">
        <label class="visually-hidden" for="workspace-quick-search">Tìm trong khu vực làm việc</label>
        <input id="workspace-quick-search" type="search" name="q" maxlength="100" placeholder="{{ $workspaceRole === 'staff' ? 'Tìm đơn hàng' : 'Tìm sản phẩm theo tên hoặc mã' }}" value="{{ request()->routeIs($searchRoute) ? ($term ?? '') : '' }}">
        <button type="submit" aria-label="Tìm"><i class="bi bi-search" aria-hidden="true"></i></button>
    </form>
    <div class="workspace-account ms-auto">
        @include('partials.notification-menu')
        <a href="{{ route('profile.show') }}" class="workspace-avatar" aria-label="Hồ sơ cá nhân"><i class="bi bi-person"></i></a>
        <div class="workspace-account-name"><strong>{{ auth()->user()->name }}</strong><small>{{ auth()->user()->roleLabel() }}</small></div>
        <form action="{{ route('logout') }}" method="post">@csrf<button class="link-button" type="submit">Đăng xuất</button></form>
    </div>
</header>
