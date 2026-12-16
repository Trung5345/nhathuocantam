@php([$description, $credit, $photoSource] = config('health-articles.photos.'.$photoKey))
<figure @class(['article-figure', 'article-figure-inline' => $inlinePhoto ?? false])>
    <img src="{{ asset('images/articles/pexels/'.$photoKey.'.webp') }}" alt="{{ $description }}"
        @if ($inlinePhoto ?? false) loading="lazy" decoding="async"
        @else width="1200" height="800" fetchpriority="high" @endif>
    @if ($showCaption ?? true)
        <figcaption>{{ $description }} Ảnh minh họa <a href="{{ $photoSource }}">{{ $credit }} / Pexels</a></figcaption>
    @endif
</figure>
