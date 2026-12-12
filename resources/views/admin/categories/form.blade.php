@extends('layout')
@section('title', 'Danh mục · An Tâm')

@section('content')
<section class="form-panel">
    <h1>{{ $category->exists ? 'Sửa danh mục' : 'Thêm danh mục' }}</h1>
    <form method="post" action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}" class="d-grid gap-3">
        @csrf
        @if ($category->exists) @method('PUT') @endif
        <div><label class="form-label" for="name">Tên danh mục</label><input id="name" name="name" class="form-control" value="{{ old('name', $category->name) }}" required maxlength="100"></div>
        <div><label class="form-label" for="description">Mô tả</label><textarea class="form-control" name="description" id="description" rows="4" maxlength="600">{{ old('description', $category->description) }}</textarea></div>
        <div><label for="parent_id" class="form-label">Danh mục cha</label><select name="parent_id" id="parent_id" class="form-select">
            <option value="">Danh mục gốc</option>@foreach ($parents as $parent)<option value="{{ $parent->id }}" @selected(old('parent_id', $category->parent_id) == $parent->id)>{{ $parent->name }}</option>@endforeach
        </select></div>
        <div class="d-flex gap-2">
            <button class="btn btn-shop" type="submit">Lưu danh mục</button><a class="btn btn-outline-shop" href="{{ route('admin.categories.index') }}">Hủy</a>
        </div>
    </form>
</section>
@endsection
