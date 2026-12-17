<form method="post" action="{{ route('pharmacist.consultations.respond', $consultation) }}" class="d-grid gap-2 mt-3">
    @csrf
    @method('PATCH')
    @if ($reopening)
        <input type="hidden" name="intent" value="request_information">
    @else
        <div>
            <label class="form-label" for="consultation-intent">Loại phản hồi</label>
            <select class="form-select" name="intent" id="consultation-intent" required>
                <option value="">Chọn loại phản hồi</option>
                <option value="request_information" @selected(old('intent') === 'request_information')>Yêu cầu khách bổ sung thông tin</option>
                <option value="complete" @selected(old('intent') === 'complete')>Gửi kết quả và hoàn thành</option>
            </select>
        </div>
    @endif
    <div>
        <label class="form-label" for="response">{{ $reopening ? 'Nội dung cần bổ sung' : 'Nội dung phản hồi' }}</label>
        <textarea class="form-control" name="response" id="response" rows="4" maxlength="5000" required>{{ old('response') }}</textarea>
    </div>
    <div><button class="btn btn-shop" type="submit">{{ $reopening ? 'Gửi yêu cầu bổ sung' : 'Gửi phản hồi' }}</button></div>
</form>
