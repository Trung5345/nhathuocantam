<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ArticleController extends Controller
{
    public function cover(Request $request, Article $article)
    {
        abort_unless($article->published || $request->user()?->role === 'admin', 404);
        $disk = Storage::disk('local');
        abort_unless($article->cover_path && $disk->exists($article->cover_path), 404);

        return $disk->response($article->cover_path, headers: [
            'Cache-Control' => 'private, no-cache',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function index(Request $request)
    {
        $requestedTopic = $request->query('topic');
        $topic = is_string($requestedTopic) ? Str::limit(trim($requestedTopic), 100, '') : '';
        $newsOnly = $request->query('loai') === 'tin-tuc';
        $published = Article::where('published', true)
            ->when($newsOnly, fn ($query) => $query->whereIn('slug', array_keys(config('health-news'))));
        $topics = (clone $published)->whereNotNull('topic')->where('topic', '!=', '')
            ->orderBy('topic')->distinct()->pluck('topic');
        $articles = $published
            ->when($topic !== '', fn ($query) => $query->where('topic', $topic))
            ->latest('id')->paginate(12)->withQueryString();

        $showTopicProducts = $topic !== '' && Product::visibleInCatalog()->where('health_topic', $topic)->exists();

        return view('articles.index', compact('articles', 'topic', 'topics', 'newsOnly', 'showTopicProducts'));
    }

    public function show(Article $article)
    {
        abort_unless($article->published, 404);

        $newsItems = config('health-news');
        $news = $newsItems[$article->slug] ?? null;
        $newsSlugs = array_keys($newsItems);
        $seasonalGuideSlugs = config('health-articles.featured');
        $seasonalGuide = in_array($article->slug, $seasonalGuideSlugs, true);
        $otherArticles = Article::where('published', true)->whereKeyNot($article->id)
            ->when($news, fn ($query) => $query->whereIn('slug', $newsSlugs),
                fn ($query) => $query->whereNotIn('slug', $newsSlugs))
            ->when($seasonalGuide, fn ($query) => $query->whereIn('slug', $seasonalGuideSlugs),
                fn ($query) => $query->whereNotIn('slug', $seasonalGuideSlugs))
            ->latest('id')->limit(3)->get();

        $additionalPhoto = config('health-articles.additional.'.$article->slug);

        $renderedSections = [];
        $articleOutline = [];
        if (str_starts_with($article->body, '## ')) {
            $sections = $additionalPhoto ? preg_split('/\R(?=## )/', $article->body, 2) : [$article->body];
            foreach ($sections as $section) {
                $html = Str::markdown($section, ['html_input' => 'escape', 'allow_unsafe_links' => false]);
                $renderedSections[] = preg_replace_callback('~<h2>(.*?)</h2>~s', function (array $heading) use (&$articleOutline) {
                    $id = 'noi-dung-'.(count($articleOutline) + 1);
                    $articleOutline[$id] = html_entity_decode(strip_tags($heading[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');

                    return '<span class="article-anchor" id="'.$id.'" aria-hidden="true"></span>'.$heading[0];
                }, $html);
            }
        }

        return view('articles.show', compact('article', 'otherArticles', 'news', 'additionalPhoto', 'renderedSections', 'articleOutline', 'seasonalGuide'));
    }
}
