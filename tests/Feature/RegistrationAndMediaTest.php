<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\HomeSlide;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RegistrationAndMediaTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_requires_the_latest_code_when_email_verification_is_enabled(): void
    {
        config(['mail.verify_registration' => true, 'mail.default' => 'array']);
        $email = 'registration@example.com';
        $this->from(route('register'))->post(route('register.store'), [
            'name' => 'Người đăng ký', 'email' => $email,
            'password' => 'SampleStrongPass!', 'password_confirmation' => 'SampleStrongPass!',
        ])->assertRedirect(route('register.verify'));
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => $email]);
        $this->get(route('register.verify'))->assertOk()->assertSee($email);

        $mailer = Mail::mailer()->getSymfonyTransport();
        $first = $mailer->messages()->last()->getOriginalMessage();
        $this->assertSame($email, $first->getTo()[0]->getAddress());
        $this->assertMatchesRegularExpression('/\b[0-9]{6}\b/', $first->getTextBody());
        preg_match('/\b[0-9]{6}\b/', $first->getTextBody(), $original);
        $wrong = $original[0] === '123456' ? '654321' : '123456';
        $this->from(route('register.verify'))->post(route('register.confirm'), ['code' => $wrong])
            ->assertSessionHasErrors('code');
        $this->from(route('register.verify'))->post(route('register.resend'))->assertSessionHasErrors('code');
        $this->travel(11)->minutes();
        $this->from(route('register.verify'))->post(route('register.confirm'), ['code' => $original[0]])
            ->assertSessionHasErrors('code');
        $this->from(route('register.verify'))->post(route('register.resend'))->assertSessionHas('success');

        $latest = $mailer->messages()->last()->getOriginalMessage();
        preg_match('/\b[0-9]{6}\b/', $latest->getTextBody(), $updated);
        $this->post(route('register.confirm'), ['code' => $updated[0]])->assertRedirect();

        $user = User::where('email', $email)->firstOrFail();
        $this->assertNotNull($user->email_verified_at);
        $this->assertAuthenticatedAs($user);
    }

    public function test_admin_can_upload_article_covers_and_replace_slide_images(): void
    {
        $disk = Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin']);
        $articleData = [
            'title' => 'Bài viết có ảnh', 'slug' => 'bai-viet-co-anh',
            'excerpt' => 'Tóm tắt', 'body' => 'Nội dung', 'published' => 0,
        ];
        $this->actingAs($admin)->post(route('admin.articles.store'), $articleData + [
            'cover_upload' => UploadedFile::fake()->image('cover.webp'),
        ])->assertRedirect(route('admin.articles.index'));
        $article = Article::whereSlug($articleData['slug'])->firstOrFail();
        $oldCover = $article->cover_path;
        $disk->assertExists($oldCover);
        $this->get(route('articles.cover', $article))->assertOk();

        $this->actingAs(User::factory()->create())->get(route('articles.cover', $article))->assertNotFound();
        $slide = 'theo-doi-suc-khoe';
        $slideUrl = route('admin.home-slides.update', $slide);
        $this->put($slideUrl, ['slide_image' => UploadedFile::fake()->image('slide.jpg')])->assertForbidden();
        $this->actingAs($admin)->put(route('admin.articles.update', $article), ['published' => 1] + $articleData)
            ->assertRedirect(route('admin.articles.index'));
        $this->get(route('articles.show', $article->slug))->assertOk()->assertSee(route('articles.cover', $article));

        $this->from(route('admin.home-slides.index'))->put($slideUrl, [
            'slide_image' => UploadedFile::fake()->image('slide.jpg'),
        ])->assertRedirect(route('admin.home-slides.index'));
        $path = HomeSlide::findOrFail($slide)->image_path;
        $disk->assertExists($path);
        $this->get(route('home.slide-image', $slide))->assertOk()->assertHeader('content-type', 'image/jpeg');
        $this->put($slideUrl, ['slide_image' => UploadedFile::fake()->image('replacement.png')])->assertRedirect();
        $disk->assertMissing($path);
        $this->get(route('home.slide-image', $slide))->assertOk()->assertHeader('content-type', 'image/png');

        $this->put(route('admin.articles.update', $article), ['remove_cover' => 1] + $articleData)->assertRedirect();
        $disk->assertMissing($oldCover);
    }

    public function test_uploaded_banner_artwork_replaces_slide_copy_and_extra_slides_join_the_selected_carousel(): void
    {
        $disk = Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get(route('admin.home-slides.index'))->assertOk()
            ->assertSee(route('admin.home-slides.update', 'tu-van-don-thuoc'))
            ->assertSee(route('admin.home-slides.update', 'uu-dai'));

        foreach (array_keys(HomeSlide::SLOTS) as $slot) {
            $this->put(route('admin.home-slides.update', $slot), [
                'slide_image' => UploadedFile::fake()->image('banner.jpg'),
            ])->assertRedirect();
        }

        foreach (['primary' => 'Banner hội viên', 'secondary' => 'Chương trình tháng này'] as $group => $title) {
            $this->post(route('admin.home-slides.store'), [
                'carousel' => $group,
                'title' => $title,
                'slide_image' => UploadedFile::fake()->image('campaign.webp'),
            ])->assertRedirect();
        }
        $extra = HomeSlide::where('carousel', 'primary')->firstOrFail();

        $home = $this->get(route('home'))->assertOk()
            ->assertDontSee('class="campaign-copy"', false);
        foreach (array_keys(HomeSlide::SLOTS) as $slot) {
            $home->assertSee(route('home.slide-image', $slot));
        }
        $home->assertSee('data-bs-target="#campaign-carousel" data-bs-slide-to="2"', false)
            ->assertSee('data-bs-target="#offer-carousel" data-bs-slide-to="2"', false)
            ->assertSee('Banner hội viên')
            ->assertSee('Chương trình tháng này');
        $this->get(route('home.slide-image', $extra->slide))->assertOk();

        $this->delete(route('admin.home-slides.destroy', $extra->slide))->assertRedirect();
        $disk->assertMissing($extra->image_path);
        $this->get(route('home.slide-image', $extra->slide))->assertNotFound();
        $this->delete(route('admin.home-slides.destroy', 'gioi-thieu'))->assertRedirect();
        $this->get(route('home'))->assertOk()->assertSee('class="campaign campaign-main"', false)
            ->assertDontSee('Banner hội viên');
    }

    public function test_banner_upload_accepts_avif_content_with_a_webp_filename(): void
    {
        if (! function_exists('imageavif')) {
            $this->markTestSkipped('GD AVIF encoding is unavailable.');
        }

        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin']);
        $slot = 'gioi-thieu';
        $file = tmpfile();

        try {
            $path = stream_get_meta_data($file)['uri'];
            imageavif(imagecreatetruecolor(64, 24), $path);
            $this->actingAs($admin)->put(route('admin.home-slides.update', $slot), [
                'slide_image' => new UploadedFile($path, 'banner.webp', 'image/webp', null, true),
            ])->assertRedirect()->assertSessionHasNoErrors();
        } finally {
            fclose($file);
        }

        $this->get(route('home.slide-image', $slot))->assertOk()->assertHeader('Content-Type', 'image/avif');
    }
}
