@extends('layout')
@section('title', $article->title.' · An Tâm')
@section('content')
<nav class="store-breadcrumb" aria-label="Đường dẫn">
    <a href="{{ route('home') }}">Trang chủ</a>
    <a href="{{ route('articles.index') }}">Góc sức khỏe</a>
    <span aria-current="page">Bài viết</span>
</nav>

<article class="form-panel article-reading">
    @if ($article->topic)
        <a class="article-topic-link" href="{{ route('articles.index', ['topic' => $article->topic] + ($news ? ['loai' => 'tin-tuc'] : [])) }}">{{ $article->topic }}</a>
    @endif
    <h1>{{ $article->title }}</h1>
    @if ($article->excerpt)
        <p class="article-lead">{{ $article->excerpt }}</p>
    @endif
    @if ($news)
        <p class="article-news-date">WHO Việt Nam · <time datetime="{{ $news['date'] }}">{{ \Illuminate\Support\Carbon::parse($news['date'])->format('d/m/Y') }}</time></p>
    @endif
    @if ($article->coverImage())
        @include('articles.figure', ['photoKey' => $article->slug])
    @endif
    <div class="article-body">
        @if (str_starts_with($article->body, '## '))
            @php($sections = $additionalPhoto ? preg_split('/\R(?=## )/', $article->body, 2) : [$article->body])
            @foreach ($sections as $section)
                {!! \Illuminate\Support\Str::markdown($section, ['html_input' => 'escape', 'allow_unsafe_links' => false]) !!}
                @if ($additionalPhoto && $loop->first)
                    @include('articles.figure', ['photoKey' => $additionalPhoto, 'inlinePhoto' => true])
                @endif
            @endforeach
        @else
            @foreach (preg_split('/\R\h*\R/', trim($article->body), -1, PREG_SPLIT_NO_EMPTY) as $paragraph)
                <p class="product-description">{{ $paragraph }}</p>
            @endforeach
            @if ($additionalPhoto)
                @include('articles.figure', ['photoKey' => $additionalPhoto, 'inlinePhoto' => true])
            @endif
        @endif
    </div>
    <div class="article-actions">
        <a href="{{ route('articles.index') }}"><i class="bi bi-arrow-left" aria-hidden="true"></i> Tất cả bài viết</a>
        @if ($news)
            <a class="btn btn-primary btn-shop" href="{{ $news['source'] }}">Đọc bài gốc trên WHO</a>
        @elseif (auth()->guest() || auth()->user()->role === 'user')
            <a class="btn btn-primary btn-shop" href="{{ route('consultations.create') }}">Gửi câu hỏi cho dược sĩ</a>
        @endif
    </div>
</article>

@if ($otherArticles->isNotEmpty())
    <section class="store-section" aria-labelledby="other-articles-title">
        <div class="section-heading"><h2 id="other-articles-title">Đọc thêm</h2></div>
        <div class="editorial-grid">
            @foreach ($otherArticles as $otherArticle)
                @include('articles.card', ['article' => $otherArticle])
            @endforeach
        </div>
    </section>
@endif
@endsection
