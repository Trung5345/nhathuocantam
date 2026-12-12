<nav class="admin-nav" aria-label="Chức năng nhân viên">
    <a @class(['active' => request()->routeIs('staff.dashboard')]) href="{{ route('staff.dashboard') }}">Tổng quan</a>
    <a @class(['active' => request()->routeIs('staff.orders.*')]) href="{{ route('staff.orders.index') }}">Xử lý đơn hàng</a>
    <a @class(['active' => request()->routeIs('staff.inventory.*')]) href="{{ route('staff.inventory.index') }}">Kho hàng</a>
</nav>
