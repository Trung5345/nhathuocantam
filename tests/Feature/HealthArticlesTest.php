<?php

namespace Tests\Feature;

use App\Models\Article;
use Database\Seeders\ArticleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HealthArticlesTest extends TestCase
{
    use RefreshDatabase;

    public function test_topic_filter_and_reading_links_use_only_published_articles(): void
    {
        $this->seed(ArticleSeeder::class);
        $draft = Article::create([
            'slug' => 'bai-nhap',
            'topic' => 'Chủ đề bản nháp',
            'title' => 'Bài viết nháp',
            'excerpt' => 'Tóm tắt',
            'body' => 'Nội dung',
            'published' => false,
        ]);
        $respiratory = Article::where('slug', 'ho-hap')->firstOrFail();
        $skin = Article::where('slug', 'da-lieu')->firstOrFail();

        $filtered = $this->get(route('articles.index', ['topic' => 'Hô hấp']))
            ->assertOk()
            ->assertSee($respiratory->title)
            ->assertDontSee($skin->title)
            ->assertDontSee($draft->topic);
        $this->assertMatchesRegularExpression('/aria-current="true"\s*>Hô hấp<\/a>/u', $filtered->getContent());

        $this->get(route('articles.show', $respiratory->slug))
            ->assertOk()
            ->assertSee(asset('images/articles/pexels/ho-hap.webp'))
            ->assertSee(asset('images/articles/pexels/ho-hap-nhiet-ke.webp'))
            ->assertSee('Barbara Olsen / Pexels')
            ->assertSee('<h2>Ghi lại triệu chứng theo trình tự</h2>', false)
            ->assertSee('<blockquote>', false)
            ->assertSee('Lập danh sách thuốc và sản phẩm bạn đang dùng.')
            ->assertSee(route('consultations.create'))
            ->assertSee($skin->title)
            ->assertDontSee($draft->title);

        $this->get(route('articles.show', $draft->slug))->assertNotFound();
        $this->get(route('articles.index', ['topic' => $draft->topic]))
            ->assertOk()
            ->assertSee('Chưa có bài viết trong chủ đề này.');
    }

    public function test_news_filter_retains_topics_and_links_to_the_original_story(): void
    {
        $this->seed(ArticleSeeder::class);
        $slug = 'kiem-soat-thuoc-la-2026';
        $news = config('health-news.'.$slug);
        $guide = Article::where('slug', 'ho-hap')->firstOrFail();

        $this->get(route('articles.index', ['loai' => 'tin-tuc', 'topic' => 'Hô hấp']))
            ->assertOk()
            ->assertSee($news['title'])
            ->assertDontSee($guide->title)
            ->assertDontSee(config('health-news.suc-khoe-hoc-duong-2026.title'));

        $this->get(route('articles.show', $slug))
            ->assertOk()
            ->assertSee('datetime="2026-11-22"', false)
            ->assertSee($news['source'])
            ->assertSee(asset('images/articles/pexels/'.$slug.'.webp'));
    }

    public function test_legacy_article_body_is_rendered_as_plain_text(): void
    {
        $article = Article::create([
            'slug' => 'huong-dan-cu',
            'title' => 'Hướng dẫn đã đăng',
            'excerpt' => 'Tóm tắt',
            'body' => "Dòng **giữ nguyên**.\nDòng thứ hai.",
            'published' => true,
        ]);

        $this->get(route('articles.show', $article->slug))
            ->assertOk()
            ->assertSee('Dòng **giữ nguyên**.')
            ->assertSee('Dòng thứ hai.')
            ->assertDontSee('images/articles/huong-dan-cu.webp');
    }

    public function test_reseeding_upgrades_original_sample_text_and_keeps_editorial_changes(): void
    {
        $this->seed(ArticleSeeder::class);
        $respiratory = Article::where('slug', 'ho-hap')->firstOrFail();
        $newBody = $respiratory->body;
        $respiratory->update([
            'body' => 'Khi gửi yêu cầu tư vấn, bạn có thể ghi rõ điều muốn hỏi, thông tin trên nhãn hoặc đơn đã được cấp. Tránh đưa thông tin sức khỏe cá nhân vào nội dung công khai. Mục tư vấn trong An Tâm chỉ chia sẻ tệp với tài khoản được phân quyền.',
        ]);
        $skin = Article::where('slug', 'da-lieu')->firstOrFail();
        $skin->update(['body' => 'Nội dung quản trị viên đã chỉnh sửa.', 'published' => false]);

        $this->seed(ArticleSeeder::class);

        $this->assertSame($newBody, $respiratory->fresh()->body);
        $this->assertSame('Nội dung quản trị viên đã chỉnh sửa.', $skin->fresh()->body);
        $this->assertFalse($skin->fresh()->published);
        $this->assertDatabaseCount('articles', 10);
    }
}
