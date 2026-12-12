<div class="table-product">
    <div class="table-product-photo">@include('catalog.image')</div>
    <div><a href="{{ $productLink }}">{{ $product->name }}</a><small class="d-block text-secondary">{{ $product->product_type->label() }}</small></div>
</div>
