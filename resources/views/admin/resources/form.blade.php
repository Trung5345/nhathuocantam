@extends('layout')
@section('title', $title.' · An Tâm')
@section('content')
<section class="form-panel">
    <h1>{{ $item->exists ? 'Sửa' : 'Thêm' }} {{ mb_strtolower($title) }}</h1>
    <form method="post" class="d-grid gap-3" @if ($resource === 'articles') enctype="multipart/form-data" @endif action="{{ $item->exists ? route('admin.'.$resource.'.update', $item->id) : route('admin.'.$resource.'.store') }}">
        @csrf @if ($item->exists) @method('PUT') @endif
        @foreach ($fields as $key => [$label,$type,$required])
            <div>
                @if ($type === 'checkbox')
                    <input type="hidden" name="{{ $key }}" value="0">
                    <label class="form-check"><input type="checkbox" name="{{ $key }}" value="1" class="form-check-input" @checked(old($key,$item->{$key}))> {{ $label }}</label>
                @else
                    <label for="record-{{ $key }}" class="form-label">{{ $label }}</label>
                    @if ($type === 'textarea')
                        <textarea class="form-control" name="{{ $key }}" id="record-{{ $key }}" rows="{{ $key==='body' ? 8 : 3 }}" @required($required)>{{ old($key,$item->{$key}) }}</textarea>
                    @else
                        <input class="form-control" name="{{ $key }}" id="record-{{ $key }}" type="{{ $type }}" value="{{ old($key,$item->{$key}) }}" @required($required)>
                    @endif
                @endif
            </div>
        @endforeach
        @if ($resource === 'articles')
            <div>
                <label class="form-label" for="cover-upload">Ảnh bìa bài viết</label>
                @if ($cover = $item->coverImage())
                    <img class="img-thumbnail d-block mb-2" src="{{ asset($cover) }}" alt="Ảnh bìa hiện tại" width="160">
                @endif
                <input class="form-control" id="cover-upload" type="file" name="cover_upload" accept="image/jpeg,image/png,image/webp" aria-describedby="cover-upload-help">
                <p class="form-text mb-1" id="cover-upload-help">Ảnh JPG, PNG hoặc WebP, tối đa 5 MB. Chọn tệp mới để thay ảnh hiện tại.</p>
                @if ($item->cover_path)
                    <label class="form-check"><input class="form-check-input" type="checkbox" name="remove_cover" value="1" @checked(old('remove_cover'))> Gỡ ảnh đã tải lên</label>
                @endif
            </div>
        @endif
        <div><button class="btn btn-shop" type="submit">Lưu</button> <a class="btn btn-outline-shop" href="{{ route('admin.'.$resource.'.index') }}">Hủy</a></div>
    </form>
</section>
@endsection
