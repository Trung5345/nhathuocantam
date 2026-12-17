<header class="workspace-header">
    <div class="workspace-context">
        <details class="workspace-menu">
            <summary aria-label="Mở menu"><i class="bi bi-list"></i></summary>
            @include('partials.workspace-nav')
        </details>
        <a class="workspace-home" href="{{ route(auth()->user()->dashboardRoute()) }}">@if ($operationsWorkspace)<i class="bi bi-house-door" aria-hidden="true"></i> @endif{{ auth()->user()->roleLabel() }} · An Tâm</a>
    </div>
    @if ($workspaceRole === 'admin')
        <a class="btn btn-shop workspace-add-product" href="{{ route('admin.products.create') }}"><i class="bi bi-plus-lg" aria-hidden="true"></i> Thêm sản phẩm</a>
    @endif
    @php($searchRoute = match ($workspaceRole) { 'admin' => 'admin.products.index', 'pharmacist' => 'pharmacist.catalog.index', default => 'staff.orders.index' })
    @php($searchPlaceholder = match ($workspaceRole) { 'staff' => 'Tìm đơn theo mã, SĐT hoặc tên khách', 'pharmacist' => 'Tìm thuốc theo tên hoặc hoạt chất', default => 'Tìm sản phẩm theo tên hoặc mã' })
    <form class="header-search workspace-search" action="{{ route($searchRoute) }}" role="search">
        <label class="visually-hidden" for="workspace-quick-search">Tìm trong khu vực làm việc</label>
        <input id="workspace-quick-search" type="search" name="q" maxlength="100" placeholder="{{ $searchPlaceholder }}" value="{{ request()->routeIs($searchRoute) ? ($term ?? '') : '' }}">
        <button type="submit" aria-label="Tìm"><i class="bi bi-search" aria-hidden="true"></i></button>
    </form>
    <div class="workspace-account ms-auto">
        @include('partials.notification-menu')
        <a href="{{ route('profile.show') }}" class="workspace-avatar" aria-label="Hồ sơ cá nhân"><i class="bi bi-person"></i></a>
        <div class="workspace-account-name"><strong>{{ auth()->user()->name }}</strong><small>{{ auth()->user()->roleLabel() }}</small></div>
        <form action="{{ route('logout') }}" method="post">@csrf<button class="{{ $operationsWorkspace ? 'btn btn-sm btn-outline-shop workspace-logout' : 'link-button' }}" type="submit">@if ($operationsWorkspace)<i class="bi bi-box-arrow-right" aria-hidden="true"></i> @endifĐăng xuất</button></form>
    </div>
</header>
