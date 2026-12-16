@extends('layout')
@section('title', 'Chi tiết tư vấn · An Tâm')
@section('content')
@php($canConsult = $pharmacist && Gate::allows('perform-work'))
<a class="back-link" href="{{ route($pharmacist ? 'pharmacist.consultations.index' : 'consultations.index') }}">Về danh sách yêu cầu</a>
<div class="section-heading">
    <h1 class="text-break">{{ $consultation->subject }}</h1>
    <span class="badge text-bg-primary">{{ $consultation->statusLabel() }}</span>
</div>
<div class="consultation-review">
    <section class="order-panel">
        <h2>Đơn thuốc đính kèm</h2>
        @if ($mime)
            @php($preview = route('consultations.preview', $consultation))
            @if (str_starts_with($mime, 'image/'))
                <button type="button" class="prescription-preview" data-bs-toggle="modal" data-bs-target="#prescription-zoom" aria-label="Phóng to đơn thuốc"><img src="{{ $preview }}" alt="Ảnh đơn thuốc"></button>
                <div class="modal fade" id="prescription-zoom" tabindex="-1" aria-labelledby="prescription-title" aria-hidden="true"><div class="modal-dialog modal-dialog-centered modal-xl"><div class="modal-content">
                    <div class="modal-header"><h2 class="modal-title h5" id="prescription-title">Ảnh đơn thuốc</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button></div>
                    <div class="modal-body prescription-modal"><img src="{{ $preview }}" alt="Ảnh đơn thuốc phóng to" loading="lazy"></div>
                </div></div></div>
            @elseif ($mime === 'application/pdf')
                <iframe src="{{ $preview }}" class="prescription-pdf" title="Bản PDF đơn thuốc" loading="lazy"></iframe>
            @endif
            <div class="mt-2"><a class="btn btn-outline-shop" href="{{ route('consultations.attachment', $consultation) }}">Tải tệp đơn thuốc</a></div>
        @else
            <p class="text-secondary">Yêu cầu chưa có tệp đính kèm.</p>
        @endif
    </section>
    <section class="order-panel">
        <h2>Thông tin yêu cầu</h2>
        @if ($pharmacist)<p class="text-secondary">{{ $consultation->customer->name }}</p>@endif
        <p class="product-description">{{ $consultation->message }}</p>
        @foreach ($consultation->messages as $message)
            <div class="consultation-message">
                <strong>{{ $message->kind === 'request' ? 'Dược sĩ yêu cầu bổ sung' : 'Khách đã bổ sung' }}</strong>
                @if ($message->body !== '')<p class="product-description mb-0">{{ $message->body }}</p>@endif
                @if ($message->attachment)
                    <div><a href="{{ route('consultations.supplement.attachment', [$consultation, $message]) }}">Tải tệp bổ sung</a></div>
                @endif
            </div>
        @endforeach
        @if ($consultation->reviewed_at)
            <hr><h2>Phản hồi của dược sĩ</h2>
            <p class="text-secondary">{{ $consultation->reviewer?->name }} · {{ $consultation->reviewed_at->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }}</p>
            <p class="product-description">{{ $consultation->response }}</p>
        @elseif ($canConsult && $consultation->assigned_to === null && in_array($consultation->workflow_status, ['pending', 'information_needed'], true))
            <form method="post" action="{{ route('pharmacist.consultations.claim', $consultation) }}">@csrf<button class="btn btn-shop" type="submit">Tiếp nhận yêu cầu</button></form>
        @elseif ($canConsult && $consultation->assigned_to === auth()->id() && $consultation->workflow_status === 'processing')
            <details class="consultation-action"><summary>Yêu cầu khách bổ sung thông tin</summary>
                <form method="post" action="{{ route('pharmacist.consultations.request-info', $consultation) }}" class="d-grid gap-2">
                    @csrf <label for="info-body" class="form-label">Nội dung cần bổ sung</label><textarea id="info-body" class="form-control" rows="3" name="body" maxlength="5000" required>{{ old('body') }}</textarea>
                    <div><button class="btn btn-outline-shop" type="submit">Gửi yêu cầu bổ sung</button></div>
                </form>
            </details>
            <form method="post" action="{{ route('pharmacist.consultations.respond', $consultation) }}" class="d-grid gap-2 mt-3">
                @csrf @method('PATCH')
                <div><label class="form-label" for="response">Kết quả kiểm tra và nội dung tư vấn</label><textarea class="form-control" name="response" id="response" rows="5" maxlength="5000" required>{{ old('response') }}</textarea></div>
                <div><button class="btn btn-shop" type="submit">Gửi phản hồi và hoàn thành</button></div>
            </form>
        @elseif (! $pharmacist && $consultation->workflow_status === 'information_needed')
            <form method="post" action="{{ route('consultations.supplement', $consultation) }}" enctype="multipart/form-data" class="d-grid gap-2">
                @csrf <label for="supplement-body" class="form-label">Thông tin bổ sung</label><textarea id="supplement-body" class="form-control" rows="4" name="body" maxlength="5000">{{ old('body') }}</textarea>
                <div>
                    <label class="form-label" for="supplement-attachment">Tệp bổ sung</label>
                    <input id="supplement-attachment" class="form-control" type="file" name="attachment" accept="application/pdf,image/jpeg,image/png,image/webp" aria-describedby="supplement-help">
                    <small class="form-text" id="supplement-help">Nhập nội dung hoặc đính kèm một tệp PDF, JPG, PNG hay WebP tối đa 3 MB.</small>
                </div>
                <div><button class="btn btn-shop" type="submit">Gửi bổ sung</button></div>
            </form>
        @else
            <p class="text-secondary mb-0">{{ $consultation->statusLabel() }}</p>
        @endif
        @if ($canConsult && $consultation->assigned_to === auth()->id() && in_array($consultation->workflow_status, ['processing', 'information_needed'], true))
            <form class="mt-3" method="post" action="{{ route('pharmacist.consultations.release', $consultation) }}">
                @csrf
                <div class="mb-2">
                    <label for="handoff-reason" class="form-label">Lý do bàn giao</label>
                    <textarea class="form-control" id="handoff-reason" name="handoff_reason" maxlength="500" rows="2" required>{{ old('handoff_reason') }}</textarea>
                </div>
                <button class="btn btn-outline-shop" type="submit">Trả ca về hàng chờ</button>
            </form>
        @endif
        @if ($canSummarize)
            <hr><h2>Tóm tắt ca bằng AI</h2>
            <p class="small text-secondary">Bản nháp nội bộ dựa trên yêu cầu ban đầu và tối đa 12 lượt trao đổi gần nhất. Hãy đối chiếu nội dung gốc trước khi phản hồi.</p>
            @if ($summary !== null)
                <p class="product-description text-break">{{ $summary }}</p>
            @elseif ($summaryError !== null)
                <p class="text-secondary" role="status">{{ $summaryError }}</p>
            @endif
            @if ($canConsult)
            <form method="post" action="{{ route('pharmacist.consultations.summarize', $consultation) }}" data-consultation-summary>
                @csrf
                <button class="btn btn-outline-shop" type="submit">Tạo bản tóm tắt</button>
                <span class="small text-secondary ms-2" role="status" hidden>Đang tạo bản tóm tắt…</span>
            </form>
            @endif
        @endif
        @if ($pharmacist)
            <hr><h2>Lịch sử bàn giao</h2>
            @forelse ($consultation->assignments as $assignment)
                <article class="border-bottom py-2">
                    <strong>{{ match ($assignment->action) {
                        'claimed' => 'Tiếp nhận ca',
                        'role_changed' => 'Trả ca do đổi vai trò',
                        default => 'Trả ca về hàng chờ',
                    } }}</strong>
                    <div>{{ $assignment->actor?->name ?? 'Tài khoản đã xóa' }}
                        @if ($assignment->action === 'role_changed')
                            · Dược sĩ trước đó {{ $assignment->pharmacist?->name ?? 'Tài khoản đã xóa' }}
                        @endif
                        · <time datetime="{{ $assignment->created_at->toAtomString() }}">{{ $assignment->created_at->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }}</time>
                    </div>
                    @if ($assignment->reason)<p class="mb-0 text-break">{{ $assignment->reason }}</p>@endif
                </article>
            @empty
                <p class="text-secondary mb-0">Chưa có sự kiện bàn giao được ghi nhận.</p>
            @endforelse
        @endif
    </section>
</div>
@endsection
