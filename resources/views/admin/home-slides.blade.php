@extends('layout')
@section('title', 'Ảnh trang chủ · An Tâm')

@section('content')
<div class="workspace-title"><h1>Ảnh trang chủ</h1></div>
<div class="dashboard-grid">
    @foreach ($slides as $key => [$label])
        <section class="workspace-panel">
            <header class="panel-heading"><h2>{{ $label }}</h2></header>
            <img class="img-thumbnail mb-3 w-100" src="{{ route('home.slide-image', $key) }}" alt="Ảnh slide hiện tại">
            <form method="post" enctype="multipart/form-data" action="{{ route('admin.home-slides.update', $key) }}">
                @csrf
                @method('PUT')
                <label class="form-label" for="slide-{{ $key }}">Chọn ảnh mới</label>
                <input class="form-control" type="file" name="slide_image" id="slide-{{ $key }}" accept="image/jpeg,image/png,image/webp" required>
                <p class="form-text">Ảnh ngang JPG, PNG hoặc WebP, tối đa 5 MB.</p>
                <button class="btn btn-shop" type="submit">Lưu ảnh</button>
            </form>
        </section>
    @endforeach
</div>
@endsection
