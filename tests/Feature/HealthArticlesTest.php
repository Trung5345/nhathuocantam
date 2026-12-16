<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Product;
use App\Services\CatalogImport;
use Database\Seeders\ArticleSeeder;
use Database\Seeders\SeasonalStockSeeder;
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

    public function test_homepage_featured_health_guides_link_to_published_articles_with_sources(): void
    {
        $this->seed(ArticleSeeder::class);
        $homepage = $this->get(route('home'))->assertOk();

        foreach ([
            'tay-chan-mieng' => 'https://www.cdc.gov/hand-foot-mouth/default.html',
            'viem-mang-nao-mo-cau' => 'https://www.cdc.gov/meningococcal/about/index.html',
            'cum-mua' => 'https://www.who.int/news-room/fact-sheets/detail/influenza-%28seasonal%29',
            'sot-xuat-huyet' => 'https://www.who.int/news-room/fact-sheets/detail/dengue-and-severe-dengue',
        ] as $slug => $source) {
            $url = route('articles.show', $slug);
            $homepage->assertSee($url);
            $this->get($url)->assertOk()->assertSee('id="noi-dung-4"', false)->assertSee($source);
        }
    }

    public function test_seasonal_tabs_show_only_their_curated_catalog_products(): void
    {
        $this->seed();
        $this->seed(ArticleSeeder::class);
        $import = app(CatalogImport::class);
        $selectedSkus = ['REF-LIFEBUOY-VIT10-450', 'REF-SOFFELL-CAM-80', 'OMRON-MC-246', 'OMRON-MC-720'];
        $rows = collect($import->read(database_path('data/catalog.json')))->whereIn('sku', $selectedSkus)->values()->all();
        $import->import($rows);

        $inStock = Product::where('sku', 'REF-LIFEBUOY-VIT10-450')->firstOrFail();
        $inStock->update(['online_enabled' => true, 'stock' => 10]);
        $expired = Product::where('sku', 'OMRON-MC-246')->firstOrFail();
        $expired->update(['online_enabled' => true, 'stock' => 10, 'compare_at_price' => $expired->price + 10000]);
        $expired->batches()->create(['lot_number' => 'EXPIRED', 'expires_on' => '2000-01-01', 'quantity' => 10]);
        $outOfStock = Product::where('sku', 'OMRON-MC-720')->firstOrFail();
        $outOfStock->update(['online_enabled' => true]);

        $homepage = $this->get(route('home'))->assertOk()
            ->assertSee('Nước rửa tay Lifebuoy Vitamin+')
            ->assertDontSee('Xịt xua muỗi Soffell hương cam 80 ml')
            ->assertDontSee('product-guide-note', false)
            ->assertSee('home-health-products', false);
        $groups = $homepage->viewData('healthProductGroups');
        foreach (['products', 'offers', 'bestsellers'] as $section) {
            foreach ($homepage->viewData($section) as $product) {
                $this->assertTrue($product->canBuyOnline());
                $this->assertGreaterThan(0, $product->sellableStock());
            }
        }

        foreach (Product::whereIn('sku', $selectedSkus)->get() as $product) {
            $this->assertNotEmpty($product->photoUrls());
            $this->get(route('products.index', ['q' => $product->sku]))->assertOk()->assertSee($product->imageUrl());
        }
        $this->get(route('products.index', ['q' => $expired->sku]))->assertOk()->assertSee('Hết hàng');
        $this->get(route('products.index', ['q' => $outOfStock->sku]))->assertOk()->assertSee('Hết hàng');

        $this->assertSame(['REF-LIFEBUOY-VIT10-450'], $groups->get('tay-chan-mieng')->pluck('sku')->all());
        $this->assertSame([], $groups->get('viem-mang-nao-mo-cau')->pluck('sku')->all());
        $this->assertSame(['REF-LIFEBUOY-VIT10-450'], $groups->get('cum-mua')->pluck('sku')->all());
        $this->assertSame([], $groups->get('sot-xuat-huyet')->pluck('sku')->all());

        $this->seed(SeasonalStockSeeder::class);
        $this->seed(SeasonalStockSeeder::class);

        $groups = $this->get(route('home'))->assertOk()
            ->assertDontSee('Hiện chưa có sản phẩm còn hàng cho chủ đề này.')
            ->viewData('healthProductGroups');
        foreach (config('health-articles.seasonal-products') as $slug => $skus) {
            $this->assertSame(array_values(array_diff($skus, ['AT-012'])), $groups->get($slug)->pluck('sku')->all());
        }
        $this->assertSame(10, $inStock->fresh()->stock);
        $this->assertSame(24, $outOfStock->fresh()->stock);
        $expired->refresh()->loadSellableStock();
        $this->assertSame(24, $expired->sellableStock());

        foreach (['tay chân miệng', 'Benh tay chan mieng'] as $term) {
            $results = $this->get(route('products.index', ['q' => $term]))->assertOk()
                ->assertSee('Sản phẩm liên quan đến Tay chân miệng')
                ->assertSee(route('articles.show', 'tay-chan-mieng'))
                ->viewData('products');
            $this->assertEqualsCanonicalizing(config('health-articles.seasonal-products.tay-chan-mieng'),
                $results->pluck('sku')->all());
        }
        $this->getJson(route('products.suggestions', ['q' => 'tay chan mieng']))
            ->assertOk()->assertJsonCount(2)->assertJsonFragment(['name' => $expired->name]);
        $this->get(route('products.index', ['q' => 'tay chân miệng', 'type' => 'otc']))
            ->assertOk()->assertSee('Không tìm thấy sản phẩm phù hợp.');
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
        $this->assertDatabaseCount('articles', 14);
    }
}
