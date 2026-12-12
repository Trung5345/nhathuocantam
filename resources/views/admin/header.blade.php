<header class="workspace-header">
    <div class="workspace-context">
        <details class="workspace-menu">
            <summary aria-label="Mở menu quản trị">☰</summary>
            @include('admin.nav')
        </details>
        <a class="workspace-home" href="{{ route('admin.dashboard') }}">Quản trị An Tâm</a>
    </div>
    <form class="header-search workspace-search" action="{{ route('admin.products.index') }}" role="search">
        <label class="visually-hidden" for="workspace-search">Tìm sản phẩm theo tên hoặc mã</label>
        <input id="workspace-search" type="search" name="q" maxlength="100" value="{{ request()->routeIs('admin.products.index') ? ($term ?? '') : '' }}" placeholder="Tìm sản phẩm theo tên hoặc mã">
        <button type="submit" aria-label="Tìm sản phẩm"><span class="search-mark" aria-hidden="true"></span></button>
    </form>
    <div class="workspace-account">
        <span class="workspace-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
        <div class="workspace-account-name"><strong>{{ auth()->user()->name }}</strong><small>Quản trị viên</small></div>
        <form action="{{ route('logout') }}" method="post">@csrf<button class="link-button" type="submit">Đăng xuất</button></form>
    </div>
</header>
