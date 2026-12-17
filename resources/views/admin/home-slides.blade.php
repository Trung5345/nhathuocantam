@extends('layout')
@section('title', 'Ảnh trang chủ · An Tâm')

@section('content')
<div class="workspace-title">
    <h1>Ảnh trang chủ</h1>
    <a class="btn btn-outline-shop" href="{{ route('home') }}">Xem trang chủ</a>
</div>
<p>Ảnh tải lên sẽ hiển thị trọn vẹn trên slide. Dùng ảnh ngang JPG, PNG, WebP hoặc AVIF, tối đa 5 MB.</p>

@foreach (\App\Models\HomeSlide::GROUPS as $group => $heading)
    @php
        $groupSlides = collect($slides)->filter(fn ($slot) => $slot[2] === $group)
            ->map(fn ($slot) => $slot[0])
            ->union($uploads->where('carousel', $group)->pluck('title', 'slide'));
    @endphp
    <section class="mb-4" aria-labelledby="group-{{ $group }}">
        <h2 class="h4 mb-3" id="group-{{ $group }}">{{ $heading }}</h2>
        <div class="dashboard-grid">
            @foreach ($groupSlides as $key => $label)
                <section class="workspace-panel">
                    <header class="panel-heading"><h3 class="h5">{{ $label }}</h3></header>
                    <img class="img-thumbnail mb-3 w-100" src="{{ route('home.slide-image', $key) }}" alt="{{ $label }}"
                        style="aspect-ratio: 3 / 1; object-fit: contain">
                    <form method="post" enctype="multipart/form-data" action="{{ route('admin.home-slides.update', $key) }}">
                        @csrf
                        @method('PUT')
                        <label class="form-label" for="slide-{{ $key }}">Chọn ảnh mới</label>
                        <input class="form-control mb-3" type="file" name="slide_image" id="slide-{{ $key }}" accept="image/jpeg,image/png,image/webp,image/avif" required>
                        <button class="btn btn-shop" type="submit">Lưu ảnh</button>
                    </form>
                    @if ($uploads->has($key))
                        @php($removeLabel = isset($slides[$key]) ? 'Khôi phục banner mặc định' : 'Xóa slide')
                        <form class="mt-2" method="post" action="{{ route('admin.home-slides.destroy', $key) }}" data-confirm="{{ $removeLabel }}?">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-outline-danger" type="submit">{{ $removeLabel }}</button>
                        </form>
                    @endif
                </section>
            @endforeach
            <section class="workspace-panel">
                <header class="panel-heading"><h3 class="h5">Thêm slide</h3></header>
                <form method="post" enctype="multipart/form-data" action="{{ route('admin.home-slides.store') }}">
                    @csrf
                    <input type="hidden" name="carousel" value="{{ $group }}">
                    <label class="form-label" for="title-{{ $group }}">Tên slide</label>
                    <input class="form-control mb-3" id="title-{{ $group }}" name="title" maxlength="100"
                        value="{{ old('carousel') === $group ? old('title') : '' }}" required>
                    <label class="form-label" for="new-{{ $group }}">Ảnh slide</label>
                    <input class="form-control mb-3" type="file" name="slide_image" id="new-{{ $group }}" accept="image/jpeg,image/png,image/webp,image/avif" required>
                    <button class="btn btn-shop" type="submit">Thêm slide</button>
                </form>
            </section>
        </div>
    </section>
@endforeach
@endsection
