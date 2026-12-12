@extends('layout')
@section('title', 'Góc sức khỏe · An Tâm')
@section('content')
<nav class="store-breadcrumb" aria-label="Đường dẫn">
    <a href="{{ route('home') }}">Trang chủ</a>
    <span aria-current="page">Góc sức khỏe</span>
</nav>

<h1>Góc sức khỏe</h1>

<nav class="article-kinds" aria-label="Loại bài viết">
    <a href="{{ route('articles.index') }}" @unless ($newsOnly) aria-current="true" @endunless>Tất cả bài viết</a>
    <a href="{{ route('articles.index', ['loai' => 'tin-tuc']) }}" @if ($newsOnly) aria-current="true" @endif>Tin tức</a>
</nav>

@if ($topics->isNotEmpty())
    <nav class="article-topics" aria-label="Lọc bài viết theo chủ đề">
        @php($kindQuery = $newsOnly ? ['loai' => 'tin-tuc'] : [])
        <a href="{{ route('articles.index', $kindQuery) }}" @if ($topic === '') aria-current="true" @endif>Mọi chủ đề</a>
        @foreach ($topics as $option)
            <a href="{{ route('articles.index', $kindQuery + ['topic' => $option]) }}" @if ($topic === $option) aria-current="true" @endif>{{ $option }}</a>
        @endforeach
    </nav>
@endif

@if ($showTopicProducts && $articles->total() > 0)
    <p><a href="{{ route('products.index', ['topic' => $topic]) }}">Xem sản phẩm liên quan đến {{ $topic }}</a></p>
@endif

<div class="editorial-grid health-grid">
    @forelse ($articles as $article)
        @include('articles.card', ['articleHeading' => 'h2', 'coverLoading' => $loop->index < 3 ? 'eager' : 'lazy'])
    @empty
        <div class="empty-state">
            <p class="mb-0">{{ $topic === '' ? 'Chưa có bài viết.' : 'Chưa có bài viết trong chủ đề này.' }}</p>
            @if ($topic !== '' || $articles->currentPage() > 1)
                <a class="d-inline-block mt-2" href="{{ route('articles.index') }}">Xem tất cả bài viết</a>
            @endif
        </div>
    @endforelse
</div>

@if ($articles->hasPages())
    <div class="mt-3">{{ $articles->links('pagination::bootstrap-5') }}</div>
@endif
@endsection
