@extends('layout')
@section('title', 'Giỏ hàng · An Tâm')

@section('content')
<div class="section-heading"><h1>Giỏ hàng</h1><a class="btn btn-outline-shop" href="{{ route('home') }}#san-pham">Tiếp tục xem sản phẩm</a></div>
@if ($cart === [])
    <p class="empty-state">Giỏ hàng đang trống.</p>
@else
    <div class="table-responsive table-panel">
        <table class="table cart-table align-middle mb-0">
            <thead><tr><th>Sản phẩm</th><th>Số lượng</th><th>Thành tiền</th><th>Thao tác</th></tr></thead>
            <tbody>
            @foreach ($cart as $id => $quantity)
                @php($product = $products->get($id))
                <tr>
                    <td>
                        @if ($product)
                            @include('catalog.table-product', ['productLink' => route('products.show', $product)])
                            @if ($priceLabel = $product->priceLabel())
                                <small class="text-secondary">{{ $priceLabel }}</small>
                            @endif
                            @if (! $product->canBuyOnline()) <p class="text-danger m-0">{{ $product->purchaseRestriction() }}</p>
                            @elseif ($product->sellableStock() < $quantity) <p class="text-danger m-0">Chỉ còn {{ $product->sellableStock() }} {{ $product->unit }}</p> @endif
                        @else
                            Sản phẩm không còn trong danh mục
                        @endif
                    </td>
                    <td>
                        @if ($product && $product->canBuyOnline() && $product->sellableStock())
                            <form class="table-actions" method="post" action="{{ route('cart.update', $product) }}">
                                @csrf @method('PATCH')
                                <input class="form-control form-control-sm quantity" type="number" min="1" max="{{ min(99, $product->sellableStock()) }}" name="quantity" value="{{ $quantity }}" aria-label="Số lượng {{ $product->name }}" required>
                                <button class="btn btn-sm btn-outline-shop" type="submit">Cập nhật</button>
                            </form>
                        @else
                            {{ $quantity }}
                        @endif
                    </td>
                    <td class="text-nowrap">{{ $product?->canBuyOnline() ? number_format($product->price * $quantity, 0, ',', '.').' đ' : '—' }}</td>
                    <td><form method="post" action="{{ route('cart.remove', $id) }}">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" type="submit">Bỏ</button></form></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="checkout-bar">
        <strong>Tổng cộng {{ number_format($total, 0, ',', '.') }} đ</strong>
        @if ($available)
            <a href="{{ route('checkout') }}" class="btn btn-shop">Đặt hàng</a>
        @else
            <p class="m-0 text-danger">Hãy cập nhật số lượng hoặc bỏ sản phẩm không thể đặt mua.</p>
        @endif
    </div>
@endif
@endsection
