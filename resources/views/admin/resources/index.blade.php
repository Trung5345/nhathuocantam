@extends('layout')
@section('title', $title.' · An Tâm')
@section('content')
<div class="section-heading"><h1>Quản lý {{ mb_strtolower($title) }}</h1><a class="btn btn-shop" href="{{ route('admin.'.$resource.'.create') }}"><i class="bi bi-plus-lg"></i> Thêm mới</a></div>
<form class="admin-search" method="get">
    <input class="form-control" type="search" name="q" value="{{ $term }}" aria-label="Tìm theo tên" placeholder="Tìm theo tên">
    <select class="form-select" name="state" aria-label="Lọc trạng thái"><option value="">Tất cả</option>
        @foreach (($resource === 'articles' ? ['published'=>'Công khai','draft'=>'Bản nháp'] : ['linked'=>'Đang sử dụng','unused'=>'Chưa sử dụng']) as $value=>$label)<option value="{{ $value }}" @selected($filter === $value)>{{ $label }}</option>@endforeach
    </select>
    <button class="btn btn-outline-shop" type="submit">Tìm</button>
</form>
<div class="table-responsive table-panel"><table class="table align-middle mb-0">
    @php($columns = $resource === 'articles' ? \Illuminate\Support\Arr::only($fields, ['title','topic','published']) : $fields)
    <thead><tr>@foreach ($columns as [$label])<th>{{ $label }}</th>@endforeach<th>Thao tác</th></tr></thead>
    <tbody>
        @forelse ($records as $item)
            <tr>
                @foreach ($columns as $key => [$label,$type])<td>{{ $type === 'checkbox' ? ($item->{$key} ? 'Công khai' : 'Bản nháp') : ($item->{$key} ?: '—') }}</td>@endforeach
                <td><div class="table-actions">
                    @include('partials.record-actions', [
                        'editUrl' => route('admin.'.$resource.'.edit', $item->id),
                        'deleteUrl' => route('admin.'.$resource.'.destroy', $item->id),
                        'recordName' => mb_strtolower($title).' '.($item->title ?? $item->name),
                        'confirmation' => 'Bạn có muốn xóa bản ghi này?',
                    ])
                </div></td>
            </tr>
        @empty <tr><td colspan="{{ count($columns)+1 }}">Chưa có bản ghi phù hợp.</td></tr>
        @endforelse
    </tbody>
</table></div>
<div class="mt-3">{{ $records->links('pagination::bootstrap-5') }}</div>
@endsection
