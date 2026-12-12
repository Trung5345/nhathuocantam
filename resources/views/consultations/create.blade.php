@extends('layout')
@section('title', 'Gửi yêu cầu tư vấn · An Tâm')
@section('content')
<a class="back-link" href="{{ route('consultations.index') }}">Về danh sách yêu cầu</a>
<section class="form-panel">
    <h1>Gửi yêu cầu tư vấn</h1>
    <p class="text-secondary">Dùng dữ liệu mẫu khi trình diễn đồ án.</p>
    <form class="d-grid gap-3" action="{{ route('consultations.store') }}" method="post" enctype="multipart/form-data">
        @csrf
        <div><label class="form-label" for="subject">Tiêu đề</label><input class="form-control" name="subject" id="subject" maxlength="150" value="{{ old('subject') }}" required></div>
        <div><label class="form-label" for="message">Nội dung cần trao đổi</label><textarea class="form-control" name="message" id="message" rows="5" maxlength="5000" required>{{ old('message') }}</textarea></div>
        <div>
            <label class="form-label" for="attachment">Tệp đơn thuốc (không bắt buộc)</label>
            <input class="form-control" type="file" name="attachment" id="attachment" accept="application/pdf,image/jpeg,image/png,image/webp" aria-describedby="attachment-help">
            <small class="form-text" id="attachment-help">PDF, JPG, PNG hoặc WebP, tối đa 3 MB.</small>
        </div>
        <div><button class="btn btn-shop" type="submit">Gửi yêu cầu</button></div>
    </form>
</section>
@endsection
