@extends('layout')
@section('title', 'Sản phẩm · An Tâm')

@section('content')
<section class="form-panel">
    <h1>{{ $product->exists ? 'Sửa sản phẩm' : 'Thêm sản phẩm' }}</h1>
    @if ($categories->isEmpty())
        <p>Hãy tạo danh mục để tiếp tục. <a href="{{ route('admin.categories.create') }}">Thêm danh mục</a></p>
    @else
        <form method="post" action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}" enctype="multipart/form-data" class="d-grid gap-3">
            @csrf
            @if ($product->exists) @method('PUT') @endif
            @if ($product->exists)<input type="hidden" name="original_stock" value="{{ old('original_stock', $product->stock) }}">@endif
            <div><label class="form-label" for="name">Tên sản phẩm</label><input id="name" name="name" class="form-control" value="{{ old('name', $product->name) }}" required maxlength="150"></div>
            <div class="row g-3">
                <div class="col-sm-6"><label class="form-label" for="sku">Mã sản phẩm (SKU)</label><input id="sku" name="sku" class="form-control" value="{{ old('sku', $product->sku) }}" required maxlength="32"></div>
                <div class="col-sm-6">
                    <label class="form-label" for="category">Danh mục</label>
                    <select name="category_id" id="category" class="form-select" required>
                        <option value="">Chọn danh mục</option>
                        @foreach ($categories as $item) <option value="{{ $item->id }}" @selected(old('category_id', $product->category_id) == $item->id)>{{ $item->name }}</option> @endforeach
                    </select>
                </div>
                <div class="col-sm-4"><label class="form-label" for="price">Giá (đ)</label><input id="price" name="price" type="number" class="form-control" value="{{ old('price', $product->price) }}" required min="0" max="100000000"></div>
                <div class="col-sm-4"><label class="form-label" for="stock">Tổng tồn</label><input id="stock" name="stock" type="number" class="form-control" value="{{ old('stock', $product->stock) }}" required min="0" max="1000000000"></div>
                <div class="col-sm-4"><label class="form-label" for="unit">Đơn vị</label><input id="unit" name="unit" class="form-control" value="{{ old('unit', $product->unit) }}" required maxlength="30" placeholder="Hộp"></div>
            </div>
            <div class="row g-3">
                <div class="col-sm-6"><label class="form-label" for="compare_at_price">Giá cũ (nếu có)</label><input type="number" class="form-control" id="compare_at_price" name="compare_at_price" min="1" max="100000000" value="{{ old('compare_at_price', $product->compare_at_price) }}"></div>
                <div class="col-sm-6"><label class="form-label" for="supplier_id">Nhà cung cấp</label><select class="form-select" id="supplier_id" name="supplier_id"><option value="">Chưa xác định</option>@foreach ($suppliers as $supplier)<option value="{{ $supplier->id }}" @selected(old('supplier_id', $product->supplier_id) == $supplier->id)>{{ $supplier->name }}</option>@endforeach</select></div>
                <div class="col-sm-6"><label class="form-label" for="health_topic">Nhóm bệnh lý đã đối chiếu</label><select class="form-select" id="health_topic" name="health_topic"><option value="">Chưa phân nhóm</option>@foreach ($topics as $topic)<option value="{{ $topic }}" @selected(old('health_topic', $product->health_topic) === $topic)>{{ $topic }}</option>@endforeach</select></div>
                <div class="col-sm-6"><label class="form-label" for="health_topic_source_url">Nguồn phân nhóm</label><input type="url" class="form-control" id="health_topic_source_url" name="health_topic_source_url" value="{{ old('health_topic_source_url', $product->health_topic_source_url) }}" maxlength="2048"></div>
                <div class="col-sm-6"><label class="form-label" for="sale_units_text">Đơn vị bán bổ sung</label><textarea class="form-control" id="sale_units_text" name="sale_units_text" rows="2" maxlength="200" placeholder="Ví dụ: Bộ 2 hộp | 2">{{ old('sale_units_text', collect($product->sale_units ?? [])->map(fn ($factor, $unit) => $unit.' | '.$factor)->implode("\n")) }}</textarea><small class="text-secondary">Mỗi dòng là một đơn vị và số đơn vị gốc tương ứng.</small></div>
                <div class="col-12"><label class="form-label" for="storage_instructions">Bảo quản</label><textarea class="form-control" id="storage_instructions" rows="2" name="storage_instructions" maxlength="3000">{{ old('storage_instructions', $product->storage_instructions) }}</textarea></div>
            </div>
            <div><label class="form-label" for="description">Mô tả</label><textarea class="form-control" name="description" id="description" rows="4" maxlength="3000">{{ old('description', $product->description) }}</textarea></div>
            @include('admin.products.sources')
            <div>
                <label class="form-label" for="image">Ảnh sản phẩm</label>
                <input class="form-control" type="file" name="image" id="image" accept="image/jpeg,image/png,image/webp" aria-describedby="image-help">
                <p class="form-text" id="image-help">JPG, PNG hoặc WebP, tối đa 3 MB. Ảnh được lưu dưới dạng WebP vuông.</p>
                <label class="form-label" for="gallery">Ảnh bổ sung (tối đa 4 ảnh)</label>
                <input class="form-control mb-2" type="file" id="gallery" name="gallery[]" multiple accept="image/jpeg,image/png,image/webp">
                @foreach ($product->photos as $photo)
                    <label class="d-inline-flex align-items-center gap-2 me-3 my-2"><img src="{{ route('product-gallery-image', [$product, $photo]) }}" width="50" height="50" alt=""><input type="checkbox" name="remove_gallery[]" value="{{ $photo->id }}"> Bỏ ảnh {{ $loop->iteration }}</label>
                @endforeach
                <label class="form-check mb-2"><input class="form-check-input" type="checkbox" name="image_permission" value="1" @checked(old('image_permission'))> Tôi xác nhận có quyền sử dụng ảnh tải lên</label>
                <div class="row g-2 mb-2">
                    <div class="col-sm-6"><label class="form-label" for="image_source_url">URL ảnh mới</label><input class="form-control" id="image_source_url" name="image_source_url" type="url" maxlength="2048" value="{{ old('image_source_url') }}"></div>
                    <div class="col-sm-6"><label class="form-label" for="packaging_reference_url">Trang tham khảo ảnh bao bì</label><input class="form-control" id="packaging_reference_url" name="packaging_reference_url" type="url" maxlength="2048" value="{{ old('packaging_reference_url', $product->packaging_reference_url) }}"></div>
                    <div class="col-sm-6"><label class="form-label" for="image_license">Giấy phép ảnh mới</label><input class="form-control" id="image_license" name="image_license" maxlength="100" value="{{ old('image_license') }}"></div>
                    <div class="col-sm-6"><label class="form-label" for="image_credit">Ghi công ảnh mới</label><input class="form-control" id="image_credit" name="image_credit" maxlength="255" value="{{ old('image_credit') }}"></div>
                </div>
                @if ($product->exists)
                    <div class="product-media admin-thumb">@include('catalog.image')</div>
                    @if ($product->image_license)<small>{{ $product->image_credit }} · {{ $product->image_license }}</small>@endif
                @endif
            </div>
            <div class="d-flex gap-2">
                <button class="btn btn-shop" type="submit">Lưu sản phẩm</button><a class="btn btn-outline-shop" href="{{ route('admin.products.index') }}">Hủy</a>
            </div>
        </form>
    @endif
</section>
@endsection
