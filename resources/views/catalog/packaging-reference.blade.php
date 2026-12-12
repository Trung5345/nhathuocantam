@if (! $hasPhoto && $product->packaging_reference_url)
    <a class="product-image-note product-image-source" href="{{ $product->packaging_reference_url }}" target="_blank" rel="noopener noreferrer"
        aria-label="Xem ảnh bao bì {{ $product->name }} tại nguồn (mở tab mới)">
        Xem ảnh bao bì <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i>
    </a>
@endif
