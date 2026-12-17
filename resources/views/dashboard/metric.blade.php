<a class="workspace-metric workspace-metric-{{ $tone }}" href="{{ $url }}">
    <span class="workspace-metric-icon"><i class="bi bi-{{ $icon }}" aria-hidden="true"></i></span>
    <span class="workspace-metric-label">{{ $label }}</span>
    <strong>{{ number_format($value, 0, ',', '.') }}{{ $suffix ?? '' }}</strong>
    @isset($detail)<span class="workspace-metric-detail">{{ $detail }}</span>@endisset
</a>
