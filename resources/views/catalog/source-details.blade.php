@php
    $isCareProduct = $product->product_type === \App\Enums\ProductType::NonDrug;
    $specifications = array_filter([
        'Danh mục' => $product->category?->name,
        'Thương hiệu' => $product->brand?->name,
        'Nhà sản xuất' => $product->manufacturer,
        'Số đăng ký' => $product->registration_number,
        ($isCareProduct ? 'Dạng sản phẩm' : 'Dạng bào chế') => $product->dosage_form,
        'Quy cách' => $product->packaging,
        'Hàm lượng' => $product->strength,
    ]);
    $sections = [
        'mo-ta' => ['Mô tả sản phẩm', []],
        'thanh-phan' => ['Thành phần', [$product->ingredients]],
        'cong-dung' => ['Công dụng', [$product->indications]],
        'cach-dung' => [$isCareProduct ? 'Cách sử dụng' : 'Cách dùng', [$product->directions]],
        'tac-dung-phu' => [$isCareProduct ? 'Phản ứng khi sử dụng' : 'Tác dụng phụ', [$product->side_effects]],
        'luu-y' => ['Lưu ý', [
            ($isCareProduct ? 'Lưu ý khi sử dụng' : 'Chống chỉ định') => $product->contraindications,
            ($isCareProduct ? 'Cảnh báo' : 'Thận trọng khi sử dụng') => $product->warnings,
        ]],
        'bao-quan' => ['Bảo quản', [$product->storage_instructions]],
    ];
    $licenseUrl = match ($product->image_license) {
        'CC BY-SA 3.0' => 'https://creativecommons.org/licenses/by-sa/3.0/',
        'CC BY-SA 4.0' => 'https://creativecommons.org/licenses/by-sa/4.0/',
        'CC0 1.0' => 'https://creativecommons.org/publicdomain/zero/1.0/',
        default => null,
    };
@endphp

<section class="catalog-info mt-4" aria-labelledby="catalog-details-title" data-product-info>
    <div class="catalog-info-header">
        <h2 id="catalog-details-title">Thông tin sản phẩm</h2>
        <div class="catalog-text-size" role="group" aria-label="Cỡ chữ thông tin sản phẩm" hidden>
            <button type="button" data-product-font="normal" aria-pressed="true">Mặc định</button>
            <button type="button" data-product-font="large" aria-pressed="false">Chữ lớn</button>
        </div>
    </div>
    <div class="catalog-info-layout">
        <nav class="catalog-info-nav" aria-label="Mục lục thông tin sản phẩm">
            @foreach ($sections as $id => [$label])
                <a href="#san-pham-{{ $id }}">{{ $label }}</a>
            @endforeach
        </nav>
        <div class="catalog-info-body">
            @foreach ($sections as $id => [$label, $content])
                <section class="catalog-info-section" id="san-pham-{{ $id }}" aria-labelledby="san-pham-{{ $id }}-title">
                    <h3 id="san-pham-{{ $id }}-title">{{ $label }}</h3>
                    @if ($id === 'mo-ta')
                        @if (filled($product->description))
                            <p class="catalog-info-text">{{ $product->description }}</p>
                        @endif
                        @if ($specifications)
                            <dl class="catalog-details">
                                @foreach ($specifications as $name => $value)
                                    <div>
                                        <dt>{{ $name }}</dt>
                                        <dd>{{ $value }}</dd>
                                    </div>
                                @endforeach
                            </dl>
                        @endif
                    @endif

                    @forelse (array_filter($content) as $name => $value)
                        @if (is_string($name))
                            <h4>{{ $name }}</h4>
                        @endif
                        <p class="catalog-info-text">{{ $value }}</p>
                    @empty
                        @if ($id !== 'mo-ta' || (blank($product->description) && !$specifications))
                            <p class="catalog-info-text text-secondary">Chưa có thông tin đã đối chiếu.</p>
                        @endif
                    @endforelse
                </section>
            @endforeach

            @php($foreignPrice = $product->foreignPriceReference())
            @if ($product->source_url || $product->information_source_url || $product->price_source_url || $foreignPrice || $product->health_topic_source_url || $product->image_license)
                <details class="catalog-sources" @if ($showSources ?? false) open @endif>
                    <summary>
                        <i class="bi bi-info-circle" aria-hidden="true"></i>
                        Nguồn thông tin và ghi công
                        <i class="bi bi-chevron-down" aria-hidden="true"></i>
                    </summary>
                    <ul class="list-unstyled mb-0">
                        @if ($product->source_url)
                            <li>
                                <a href="{{ $product->source_url }}" target="_blank" rel="noopener noreferrer">Nguồn thông tin sản phẩm</a>
                                @if ($product->source_checked_on)
                                    · Đối chiếu ngày {{ $product->source_checked_on->format('d/m/Y') }}
                                @endif
                            </li>
                        @endif
                        @if ($product->information_source_url)
                            <li><a href="{{ $product->information_source_url }}" target="_blank" rel="noopener noreferrer">Xem tài liệu hướng dẫn sử dụng</a></li>
                        @endif
                        @if ($product->price_source_url)
                            <li><a href="{{ $product->price_source_url }}" target="_blank" rel="noopener noreferrer">Nguồn giá tham khảo</a></li>
                        @endif
                        @if ($foreignPrice)
                            <li>
                                <a href="{{ $foreignPrice['source'] }}" target="_blank" rel="noopener noreferrer">Nguồn giá tham khảo nước ngoài</a>
                                · Đối chiếu ngày {{ config('foreign-drug-prices.checked_on') }}
                            </li>
                        @endif
                        @if ($product->health_topic && $product->health_topic_source_url)
                            <li><a href="{{ $product->health_topic_source_url }}" target="_blank" rel="noopener noreferrer">Nguồn phân nhóm {{ $product->health_topic }}</a></li>
                        @endif
                        @if ($product->image_license)
                            <li>
                                {{ $product->image_credit ?: 'Ảnh sản phẩm' }} ·
                                @if ($licenseUrl)
                                    <a href="{{ $licenseUrl }}" target="_blank" rel="noopener noreferrer">{{ $product->image_license }}</a>
                                    · Ảnh đã chỉnh tỷ lệ
                                @else
                                    {{ $product->image_license }}
                                @endif
                                @if ($product->image_source_url)
                                    · <a href="{{ $product->image_source_url }}" target="_blank" rel="noopener noreferrer">Ảnh gốc</a>
                                @endif
                            </li>
                        @endif
                    </ul>
                </details>
            @endif
        </div>
    </div>
</section>
