@if ($showRotation ?? true)
    <button type="button" class="campaign-rotation" data-campaign-rotation aria-label="Tự chuyển banner" aria-pressed="false" hidden>
        <i class="bi bi-play-fill" aria-hidden="true"></i>
    </button>
@endif
<div class="carousel-indicators">
    @foreach ($slideLabels as $slide => $label)
        <button type="button" data-bs-target="#{{ $carouselId }}" data-bs-slide-to="{{ $slide }}"
            @class(['active' => $loop->first]) aria-label="{{ $label }}" @if ($loop->first) aria-current="true" @endif></button>
    @endforeach
</div>
<div class="campaign-arrows">
    <button type="button" data-bs-target="#{{ $carouselId }}" data-bs-slide="prev" aria-label="Slide trước"><i class="bi bi-chevron-left" aria-hidden="true"></i></button>
    <button type="button" data-bs-target="#{{ $carouselId }}" data-bs-slide="next" aria-label="Slide tiếp theo"><i class="bi bi-chevron-right" aria-hidden="true"></i></button>
</div>
