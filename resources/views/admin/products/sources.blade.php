<fieldset class="border rounded p-3">
    <legend class="h5 float-none w-auto px-1">Nguồn, phân loại và giá</legend>
    <div class="row g-3">
        <div class="col-sm-6">
            <label class="form-label" for="product_type">Phân loại</label>
            <select class="form-select" id="product_type" name="product_type" required>
                @foreach (\App\Enums\ProductType::cases() as $option)
                    <option value="{{ $option->value }}" @selected(old('product_type', $product->product_type->value) === $option->value)>{{ $option->label() }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-sm-6">
            <label class="form-label" for="brand_id">Thương hiệu</label>
            <select class="form-select" id="brand_id" name="brand_id">
                <option value="">Cần bổ sung</option>
                @foreach ($brands as $brand)
                    <option value="{{ $brand->id }}" @selected(old('brand_id', $product->brand_id) == $brand->id)>{{ $brand->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-sm-8"><label class="form-label" for="source_url">URL nguồn sản phẩm</label><input class="form-control" id="source_url" name="source_url" type="url" maxlength="2048" value="{{ old('source_url', $product->source_url) }}"></div>
        <div class="col-sm-4"><label class="form-label" for="source_checked_on">Ngày kiểm tra nguồn</label><input class="form-control" id="source_checked_on" name="source_checked_on" type="date" value="{{ old('source_checked_on', $product->source_checked_on?->toDateString()) }}"></div>
        <div class="col-12"><label class="form-label" for="information_source_url">URL nguồn hướng dẫn sử dụng</label><input class="form-control" id="information_source_url" name="information_source_url" type="url" maxlength="2048" value="{{ old('information_source_url', $product->information_source_url) }}"></div>
        <div class="col-sm-6">
            <label class="form-label" for="price_kind">Loại giá</label>
            <select class="form-select" id="price_kind" name="price_kind" required>
                @foreach (['simulated' => 'Giá mô phỏng', 'reference' => 'Giá tham khảo', 'missing' => 'Chưa có giá (nhập 0)'] as $value => $label)
                    <option value="{{ $value }}" @selected(old('price_kind', $product->price_kind) === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-sm-6"><label class="form-label" for="price_collected_on">Ngày thu thập giá tham khảo</label><input class="form-control" id="price_collected_on" name="price_collected_on" type="date" value="{{ old('price_collected_on', $product->price_collected_on?->toDateString()) }}"></div>
        @foreach (['registration_number' => ['Số đăng ký', 80], 'manufacturer' => ['Nhà sản xuất', 255], 'dosage_form' => ['Dạng bào chế', 255], 'strength' => ['Hàm lượng', 255]] as $field => [$label, $limit])
            <div class="col-sm-6"><label class="form-label" for="{{ $field }}">{{ $label }}</label><input class="form-control" id="{{ $field }}" name="{{ $field }}" maxlength="{{ $limit }}" value="{{ old($field, $product->{$field}) }}"></div>
        @endforeach
        @foreach ([
            'ingredients' => ['Thành phần / hoạt chất', 4000],
            'packaging' => ['Quy cách', 4000],
            'indications' => ['Công dụng / chỉ định', 10000],
            'directions' => ['Cách dùng', 10000],
            'contraindications' => ['Chống chỉ định', 10000],
            'side_effects' => ['Tác dụng phụ', 10000],
            'warnings' => ['Cảnh báo / lưu ý', 10000],
        ] as $field => [$label, $limit])
            <div class="col-sm-6"><label class="form-label" for="{{ $field }}">{{ $label }}</label><textarea class="form-control" id="{{ $field }}" name="{{ $field }}" rows="2" maxlength="{{ $limit }}">{{ old($field, $product->{$field}) }}</textarea></div>
        @endforeach
        <div class="col-12">
            <input type="hidden" name="online_enabled" value="0">
            <label class="form-check"><input class="form-check-input" type="checkbox" name="online_enabled" value="1" @checked(old('online_enabled', $product->online_enabled))> Mở đặt mua mô phỏng cho sản phẩm đủ điều kiện</label>
        </div>
    </div>
</fieldset>
