@extends('layout')
@section('title', $article->title.' · An Tâm')
@section('content')
<nav class="store-breadcrumb" aria-label="Đường dẫn">
    <a href="{{ route('home') }}">Trang chủ</a>
    <a href="{{ route('articles.index') }}">Góc sức khỏe</a>
    <span aria-current="page">Bài viết</span>
</nav>

@php($coverPhotoKey = $article->cover_path ? null : $article->coverPhotoKey())
@if ($article->cover_path)
    <div class="article-hero">
        <figure class="article-figure mb-0"><img src="{{ asset($article->coverImage()) }}" alt="" width="1200" height="800" fetchpriority="high"></figure>
    </div>
@elseif ($coverPhotoKey)
    <div class="article-hero">
        @include('articles.figure', ['photoKey' => $coverPhotoKey, 'showCaption' => false])
    </div>
@endif

<article class="form-panel article-reading">
    @if ($article->topic)
        <a class="article-topic-link" href="{{ route('articles.index', ['topic' => $article->topic] + ($news ? ['loai' => 'tin-tuc'] : [])) }}">{{ $article->topic }}</a>
    @endif
    <h1>{{ $article->title }}</h1>
    @if ($news)
        <p class="article-news-date">WHO Việt Nam · <time datetime="{{ $news['date'] }}">{{ \Illuminate\Support\Carbon::parse($news['date'])->format('d/m/Y') }}</time></p>
    @endif
    <div @class(['article-reading-layout', 'article-reading-with-outline' => $articleOutline !== []])>
        @if ($articleOutline !== [])
            <nav class="article-outline" aria-label="Mục lục bài viết">
                <strong>Mục lục</strong>
                @foreach ($articleOutline as $id => $heading)
                    <a href="#{{ $id }}">{{ $heading }}</a>
                @endforeach
            </nav>
        @endif
        <div class="article-reading-copy">
            @if ($article->excerpt)
                <p class="article-lead">{{ $article->excerpt }}</p>
            @endif
            <div class="article-body">
                @forelse ($renderedSections as $section)
                    {!! $section !!}
                    @if ($additionalPhoto && $loop->first)
                        @include('articles.figure', ['photoKey' => $additionalPhoto, 'inlinePhoto' => true])
                    @endif
                @empty
                    @foreach (preg_split('/\R\h*\R/', trim($article->body), -1, PREG_SPLIT_NO_EMPTY) as $paragraph)
                        <p class="product-description">{{ $paragraph }}</p>
                    @endforeach
                    @if ($additionalPhoto)
                        @include('articles.figure', ['photoKey' => $additionalPhoto, 'inlinePhoto' => true])
                    @endif
                @endforelse
            </div>
            @if ($coverPhotoKey)
                @php([, $coverCredit, $coverSource] = config('health-articles.photos.'.$coverPhotoKey))
                <p class="article-cover-credit">Ảnh bìa <a href="{{ $coverSource }}">{{ $coverCredit }} / Pexels</a></p>
            @endif
            <div class="article-actions">
                <a href="{{ route('articles.index') }}"><i class="bi bi-arrow-left" aria-hidden="true"></i> Tất cả bài viết</a>
                @if ($news)
                    <a class="btn btn-primary btn-shop" href="{{ $news['source'] }}">Đọc bài gốc trên WHO</a>
                @elseif (! $seasonalGuide && (auth()->guest() || auth()->user()->role === 'user'))
                    <a class="btn btn-primary btn-shop" href="{{ route('consultations.create') }}">Gửi câu hỏi cho dược sĩ</a>
                @endif
            </div>
        </div>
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
