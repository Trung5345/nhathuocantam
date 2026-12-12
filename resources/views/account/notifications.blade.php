@extends('layout')
@section('title', 'Thông báo · An Tâm')
@section('content')
<div class="section-heading">
    <h1>Thông báo</h1>
    @if ($unread > 0)
        <form method="post" action="{{ route('notifications.read-all') }}">
            @csrf @method('PATCH')
            <button class="btn btn-outline-shop" type="submit">Đánh dấu tất cả đã đọc</button>
        </form>
    @endif
</div>
@forelse ($notices as $notice)
    <form class="notice-inbox-item" method="post" action="{{ route('notifications.read', $notice->id) }}">
        @csrf @method('PATCH')
        <button type="submit" @class(['notice-row', 'notice-unread' => $notice->read_at === null])>
            <strong>{{ $notice->data['title'] }}</strong>
            <span>{{ $notice->data['body'] }}</span>
            <small>{{ $notice->created_at->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }}</small>
        </button>
    </form>
@empty
    <p class="empty-state">Bạn chưa có thông báo.</p>
@endforelse
@if ($notices->hasPages())
    <div class="mt-3">{{ $notices->links('pagination::bootstrap-5') }}</div>
@endif
@endsection
