<a class="btn btn-sm btn-outline-shop record-action-icon" href="{{ $editUrl }}" aria-label="Sửa {{ $recordName }}" title="Sửa">
    <i class="bi bi-pencil" aria-hidden="true"></i>
</a>
@isset($deleteUrl)
    <form method="post" action="{{ $deleteUrl }}" data-confirm="{{ $confirmation }}">
        @csrf
        @method('DELETE')
        <button class="btn btn-sm btn-outline-danger record-action-icon" type="submit" aria-label="Xóa {{ $recordName }}" title="Xóa">
            <i class="bi bi-trash3" aria-hidden="true"></i>
        </button>
    </form>
@endisset
