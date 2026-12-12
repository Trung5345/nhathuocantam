@extends('layout')
@section('title', $title.' · An Tâm')
@section('content')
<section class="form-panel">
    <h1>{{ $item->exists ? 'Sửa' : 'Thêm' }} {{ mb_strtolower($title) }}</h1>
    <form method="post" class="d-grid gap-3" action="{{ $item->exists ? route('admin.'.$resource.'.update', $item->id) : route('admin.'.$resource.'.store') }}">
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
        <div><button class="btn btn-shop" type="submit">Lưu</button> <a class="btn btn-outline-shop" href="{{ route('admin.'.$resource.'.index') }}">Hủy</a></div>
    </form>
</section>
@endsection
