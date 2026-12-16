@php($productPhoto = ($imageUrls ?? $product->photoUrls())[0] ?? null)
<img src="{{ $productPhoto ?? $product->photoPlaceholderUrl() }}" alt="{{ $productPhoto ? $product->name : 'Chưa có ảnh sản phẩm của '.$product->name }}" loading="{{ ($eager ?? false) ? 'eager' : 'lazy' }}" width="640" height="640">
