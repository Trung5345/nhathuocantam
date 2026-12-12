<footer class="site-footer">
    <div class="container">
        <div class="footer-columns">
            <div>@include('partials.wordmark', ['brandRoute' => route('home')])<p>An tâm sức khỏe, trọn vẹn niềm tin.</p></div>
            <div><h2>Mua hàng</h2><a href="{{ route('products.index') }}">Tất cả sản phẩm</a><a href="{{ route('products.index', ['offer' => 1]) }}">Khuyến mãi</a>@if (! auth()->check() || auth()->user()->role === 'user')<a href="{{ route('cart.index') }}">Giỏ hàng</a>@endif</div>
            <div><h2>Hỗ trợ</h2><a href="{{ route('articles.index') }}">Góc sức khỏe</a><a href="{{ (!auth()->check() || auth()->user()->role === 'user') ? route('consultations.create') : route(auth()->user()->dashboardRoute()) }}">Gửi đơn thuốc</a><a href="{{ (!auth()->check() || auth()->user()->role === 'user') ? route('orders.index') : route(auth()->user()->dashboardRoute()) }}">Theo dõi đơn hàng</a></div>
            <div><h2>Tài khoản</h2>@auth<a href="{{ route('profile.show') }}">Hồ sơ cá nhân</a>@else<a href="{{ route('login') }}">Đăng nhập</a><a href="{{ route('register') }}">Đăng ký</a>@endauth</div>
        </div>
        <div class="footer-copy">
            <span>Nhà thuốc An Tâm · Đồ án Laravel · Đặt hàng mô phỏng</span>
            <span>Dữ liệu địa chỉ: <a href="https://diachiviet.com/du-lieu-mo/">Địa Chỉ Việt</a> · <a href="https://creativecommons.org/licenses/by/4.0/">CC BY 4.0</a></span>
        </div>
    </div>
</footer>
