@php
    $workspaceRole = auth()->user()?->role;
    $workspace = in_array($workspaceRole, ['admin', 'staff', 'pharmacist'], true)
        && request()->routeIs($workspaceRole.'.*', 'profile.*', 'notifications.*');
    $operationsWorkspace = $workspace && in_array($workspaceRole, ['staff', 'pharmacist'], true);
    $customerWorkspace = $workspaceRole === 'user'
        && request()->routeIs('user.dashboard', 'profile.*', 'orders.*', 'consultations.*', 'cart.index', 'checkout', 'notifications.*');
    $articlePage = request()->routeIs('articles.*');
@endphp
<!doctype html>
<html lang="vi" @class(['article-page' => $articlePage])>
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Nhà thuốc An Tâm')</title>
    <link rel="stylesheet" href="{{ asset('bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor-ui/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor-ui/fonts/be-vietnam-pro.css') }}">
    <link rel="stylesheet" href="{{ asset('shop.css') }}">
    @if ($workspace)<link rel="stylesheet" href="{{ asset('admin.css') }}">@endif
    <link rel="stylesheet" href="{{ asset('commerce.css') }}">
    @if ($articlePage)
        <script src="{{ asset('article-navigation.js') }}" data-article-index="{{ route('articles.index') }}" defer></script>
    @endif
    <script src="{{ asset('vendor-ui/bootstrap.bundle.min.js') }}" defer></script>
    <script src="{{ asset('shop.js') }}" defer></script>
    @auth
        <meta name="csrf-token" content="{{ csrf_token() }}">
        @if (config('broadcasting.default') === 'reverb' && config('broadcasting.connections.reverb.key'))
            <script src="{{ asset('vendor-ui/pusher.min.js') }}" defer></script>
        @endif
        <script src="{{ asset('notifications.js') }}" defer></script>
    @endauth
    @stack('scripts')
</head>
<body @class(['workspace-page' => $workspace, 'operations-workspace' => $operationsWorkspace, 'storefront' => ! $workspace])>
<a href="#main-content" class="visually-hidden-focusable skip-link">Đến nội dung</a>
@if ($workspace)
    <div class="workspace-shell">
        <aside class="workspace-sidebar" id="workspace-sidebar">
            @include('partials.wordmark', ['brandRoute' => route(auth()->user()->dashboardRoute())])
            @include('partials.workspace-nav')
            @if ($operationsWorkspace)
                <button class="workspace-sidebar-toggle" type="button" data-workspace-sidebar-toggle aria-controls="workspace-sidebar" aria-expanded="true" aria-label="Thu gọn thanh bên" hidden>
                    <i class="bi bi-layout-sidebar-inset" aria-hidden="true"></i><span>Thu gọn</span>
                </button>
            @endif
        </aside>
        <div class="workspace-body">
            @include('partials.workspace-header')
            <main id="main-content" class="workspace-main">
                @include('partials.flash')
                @if ($operationsWorkspace && Gate::denies('perform-work'))
                    <div class="alert workspace-shift-notice">
                        <i class="bi bi-info-circle" aria-hidden="true"></i>
                        <div>Bạn đang ngoài ca làm việc. <a href="{{ route($workspaceRole.'.schedule.index') }}">Xem lịch làm việc <i class="bi bi-arrow-right" aria-hidden="true"></i></a></div>
                    </div>
                @endif
                @yield('content')
            </main>
        </div>
    </div>
@else
    @include('partials.store-header')
    <main id="main-content" @class(['container main-content', 'customer-workspace' => $customerWorkspace])>
        @if ($customerWorkspace)
            @include('partials.customer-nav')
            <div class="customer-workspace-body">
                @include('partials.flash')
                @yield('content')
            </div>
        @else
            @include('partials.flash')
            @yield('content')
        @endif
    </main>
    @include('partials.store-footer')
@endif
<div class="shop-toast" data-toast role="status" aria-live="polite"></div>
@auth
    <div class="notice-toast-stack" data-notice-toasts></div>
    <div class="visually-hidden" data-notice-announcement role="status"></div>
@endauth
<div class="modal fade" id="confirm-action" tabindex="-1" aria-labelledby="confirm-action-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
        <div class="modal-header"><h2 class="modal-title h5" id="confirm-action-title">Xác nhận thao tác</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button></div>
        <div class="modal-body" data-confirm-message></div>
        <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button><button type="button" class="btn btn-danger" data-confirm-submit>Xác nhận</button></div>
    </div></div>
</div>
</body>
</html>
