@if (isset($url))
    <a class="campaign-artwork" href="{{ $url }}">
        <img src="{{ route('home.slide-image', $slideKey) }}" alt="{{ $label }}">
    </a>
@else
    <div class="campaign-artwork">
        <img src="{{ route('home.slide-image', $slideKey) }}" alt="{{ $label }}">
    </div>
@endif
