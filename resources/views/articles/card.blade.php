@php($articleHeading = $articleHeading ?? 'h3')
@php($cover = $article->coverImage())
@php($cardNews = config('health-news.'.$article->slug))
<article class="article-card position-relative">
    @if ($cover)
        <img class="article-card-cover" src="{{ asset($cover) }}" alt="" width="1200" height="800" loading="{{ $coverLoading ?? 'lazy' }}" decoding="async">
    @else
        <div class="article-mark" aria-hidden="true"><i class="bi bi-journal-medical"></i></div>
    @endif
    <div>
        <div class="article-card-meta">
            @if ($article->topic)<small>{{ $article->topic }}</small>@endif
            @if ($cardNews)
                <time datetime="{{ $cardNews['date'] }}">{{ \Illuminate\Support\Carbon::parse($cardNews['date'])->format('d/m/Y') }}</time>
            @endif
        </div>
        <{{ $articleHeading }} class="article-card-title">
            <a class="stretched-link" href="{{ route('articles.show', $article->slug) }}">{{ $article->title }}</a>
        </{{ $articleHeading }}>
        <p>{{ $article->excerpt }}</p>
    </div>
</article>
