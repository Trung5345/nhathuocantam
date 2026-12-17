@extends('layout')
@section('title', 'Giỏ hàng · An Tâm')

@section('content')
<section class="shopping-cart" aria-labelledby="cart-title">
    <div class="section-heading">
        <h1 id="cart-title">Giỏ hàng</h1>
        <a class="btn btn-outline-shop" href="{{ route('home') }}#san-pham"><i class="bi bi-arrow-left" aria-hidden="true"></i> Tiếp tục mua sắm</a>
    </div>
    @if ($cart === [])
        <p class="empty-state">Giỏ hàng đang trống.</p>
    @else
        <div class="shopping-cart-layout">
            <ul class="shopping-cart-items" aria-label="Sản phẩm trong giỏ hàng">
                @foreach ($cart as $id => $quantity)
                    @php
                        $product = $products->get($id);
                        $buyable = $product?->canBuyOnline();
                        $stock = $buyable ? $product->sellableStock() : 0;
                        $name = $product?->name ?? 'Sản phẩm không còn trong danh mục';
                    @endphp
                    <li class="shopping-cart-item">
                        <div class="shopping-cart-photo">
                            @if ($product)
                                @include('catalog.image')
                            @else
                                <i class="bi bi-box-seam" aria-hidden="true"></i>
                            @endif
                        </div>
                        <div class="shopping-cart-product">
                            @if ($product)
                                <a href="{{ route('products.show', $product) }}">{{ $name }}</a>
                                @if ($buyable)
                                    <small>{{ number_format($product->price, 0, ',', '.') }} đ / {{ $product->unit }}</small>
                                @endif
                            @else
                                <strong>{{ $name }}</strong>
                            @endif
                        </div>
                        <div class="shopping-cart-quantity">
                            @if ($stock > 0)
                                <form method="post" action="{{ route('cart.update', $product) }}" data-cart-quantity>
                                    @csrf @method('PATCH')
                                    <div class="shopping-cart-stepper">
                                        <button type="button" data-cart-step="-1" aria-label="Giảm số lượng {{ $name }}" hidden><i class="bi bi-dash-lg" aria-hidden="true"></i></button>
                                        <input type="number" min="1" max="{{ min(99, $stock) }}" name="quantity" value="{{ $quantity }}" aria-label="Số lượng {{ $name }}" required>
                                        <button type="button" data-cart-step="1" aria-label="Tăng số lượng {{ $name }}" hidden><i class="bi bi-plus-lg" aria-hidden="true"></i></button>
                                    </div>
                                    <button class="shopping-cart-save" type="submit">Cập nhật</button>
                                </form>
                            @else
                                <span>Số lượng {{ $quantity }}</span>
                            @endif
                        </div>
                        <div class="shopping-cart-line-total">
                            <strong>{{ $buyable ? number_format($product->price * $quantity, 0, ',', '.').' đ' : '—' }}</strong>
                            @if ($buyable && $product->compare_at_price > $product->price)
                                <del>{{ number_format($product->compare_at_price * $quantity, 0, ',', '.') }} đ</del>
                            @endif
                        </div>
                        <form class="shopping-cart-remove" method="post" action="{{ route('cart.remove', $id) }}">
                            @csrf @method('DELETE')
                            <button type="submit" aria-label="Xóa {{ $name }} khỏi giỏ hàng" title="Xóa sản phẩm"><i class="bi bi-trash3" aria-hidden="true"></i></button>
                        </form>
                        @if ($product && (! $buyable || $stock < $quantity))
                            <p class="shopping-cart-stock" role="status">
                                {{ ! $buyable ? $product->purchaseRestriction() : ($stock > 0 ? 'Chỉ còn '.$stock.' '.$product->unit : 'Sản phẩm đã hết hàng') }}
                            </p>
                        @endif
                    </li>
                @endforeach
            </ul>
            <aside class="shopping-cart-summary" aria-labelledby="cart-summary-title">
                <h2 id="cart-summary-title">Tóm tắt giỏ hàng</h2>
                <div class="shopping-cart-summary-total">
                    <span>Tổng cộng</span>
                    <strong>{{ number_format($total, 0, ',', '.') }} đ</strong>
                </div>
                @if ($available)
                    <a href="{{ route('checkout') }}" class="btn btn-shop">Đặt hàng <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                @else
                    <p class="m-0 text-danger">Hãy cập nhật số lượng hoặc bỏ sản phẩm không thể đặt mua.</p>
                @endif
            </aside>
        </div>
    @endif
</section>
@endsection
