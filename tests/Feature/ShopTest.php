<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ShopTest extends TestCase
{
    use RefreshDatabase;

    public function test_storefront_hides_categories_without_visible_products(): void
    {
        $parent = Category::create(['name' => 'Nhóm có sản phẩm']);
        $emptyParent = Category::create(['name' => 'Nhóm không có ảnh sản phẩm']);
        $child = $parent->children()->create(['name' => 'Danh mục có sản phẩm']);
        $parent->children()->create(['name' => 'Danh mục không có sản phẩm']);
        $hiddenChild = $emptyParent->children()->create(['name' => 'Danh mục chỉ có sản phẩm ẩn']);
        $product = $child->products()->create([
            'name' => 'Sản phẩm có ảnh', 'sku' => 'TEST-CATEGORY-VISIBLE',
            'price' => 15000, 'stock' => 0, 'unit' => 'Hộp', 'description' => '',
        ]);
        $hiddenChild->products()->create([
            'name' => 'Sản phẩm thiếu ảnh', 'sku' => 'TEST-CATEGORY-HIDDEN',
            'price' => 15000, 'stock' => 1, 'unit' => 'Hộp', 'description' => '',
        ]);
        $this->addCatalogPhoto($product);

        $url = route('products.index', ['category' => $parent->id]);
        $this->get($url)->assertOk()
            ->assertSee($product->name)
            ->assertSee('href="'.$url.'"', false)
            ->assertSee('<option value="'.$child->id.'"', false)
            ->assertDontSee('Danh mục không có sản phẩm')
            ->assertDontSee($emptyParent->name)
            ->assertDontSee($hiddenChild->name);
    }

    public function test_search_handles_vietnamese_and_paginated_results(): void
    {
        $this->seed();
        $this->addCatalogPhoto(...Product::all());

        $this->get('/')->assertOk()->assertSee('Xem danh mục')
            ->assertSee('data-bs-interval="2000"', false)
            ->assertSee('Thanh toán khi nhận hàng')
            ->assertSee('Gửi yêu cầu tư vấn');
        $this->get('/?page=2')->assertOk()->assertSee('Viên ngậm thảo mộc');
        $this->get(route('products.index'))->assertOk()->assertSee('page=2');
        $this->get('/?q=khau+trang')->assertOk()->assertSee('Khẩu trang 4 lớp')->assertDontSee('Bộ sơ cứu gia đình');
        $this->get('/?q=%25')->assertOk()->assertSee('Không tìm thấy sản phẩm phù hợp');
    }

    public function test_guest_and_user_are_kept_out_of_admin_routes(): void
    {
        $this->get(route('admin.products.index'))->assertRedirect(route('login'));
        $this->post(route('register.store'), [
            'name' => 'User',
            'email' => 'testing@example.com',
            'password' => 'Testing123!',
            'password_confirmation' => 'Testing123!',
            'role' => 'admin',
        ])->assertRedirect();

        $this->assertDatabaseHas('users', ['email' => 'testing@example.com', 'role' => 'user']);
        $this->get(route('admin.products.index'))->assertForbidden();
        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->assertGuest();
    }

    public function test_catalog_search_combines_multiple_brands_with_price_ranges(): void
    {
        $category = Category::create(['name' => 'Chăm sóc']);
        $brands = collect(['An', 'Bình', 'Cường'])->map(fn ($name) => Brand::create(compact('name')));
        foreach ([
            ['Dưỡng da mẫu A', 99999, 0],
            ['Dưỡng da mẫu B', 100000, 0],
            ['Dưỡng da mẫu C', 300000, 1],
            ['Dưỡng da mẫu D', 300001, 1],
            ['Dưỡng da mẫu E', 200000, 2],
            ['Dưỡng da mẫu F', 0, 0],
        ] as [$name, $price, $brand]) {
            Product::create([
                'name' => $name, 'price' => $price, 'price_kind' => $price === 0 ? 'missing' : 'simulated',
                'brand_id' => $brands[$brand]->id, 'category_id' => $category->id, 'sku' => 'TEST-'.substr($name, -1),
                'unit' => 'Tuýp', 'stock' => 0, 'description' => '',
            ]);
        }

        $this->addCatalogPhoto(...Product::all());
        $filters = ['q' => 'duong da mau', 'brand' => $brands->take(2)->pluck('id')->all()];
        $this->get(route('products.index', $filters + ['price_range' => '100k-300k']))->assertOk()
            ->assertSee('Dưỡng da mẫu B')->assertSee('Dưỡng da mẫu C')->assertDontSee('Dưỡng da mẫu A')
            ->assertDontSee('Dưỡng da mẫu D')->assertDontSee('Dưỡng da mẫu E')->assertDontSee('Dưỡng da mẫu F');
        $this->get(route('products.index', $filters + ['price_range' => 'under-100k']))->assertOk()
            ->assertSee('Dưỡng da mẫu A')->assertDontSee('Dưỡng da mẫu B')->assertDontSee('Dưỡng da mẫu F')
            ->assertViewHas('brandCounts', fn ($counts) => $counts->all() === [$brands[0]->id => 1])
            ->assertViewHas('brands', fn ($options) => $options->pluck('id')->all() === $filters['brand']);
        $this->get(route('products.index', $filters + ['price_range' => 'over-300k']))->assertOk()
            ->assertSee('Dưỡng da mẫu D')->assertDontSee('Dưỡng da mẫu C');
        $this->get(route('products.index', ['brand' => $brands[1]->id, 'min' => 300000, 'max' => 300000, 'price_range' => 'under-100k']))
            ->assertOk()->assertSee('Dưỡng da mẫu C')->assertDontSee('Dưỡng da mẫu D')->assertDontSee('Dưỡng da mẫu B');
        $this->get(route('products.index', ['min' => 300000, 'max' => 100000]))->assertOk()
            ->assertSee('Giá tối đa phải lớn hơn hoặc bằng giá tối thiểu.');
    }

    public function test_admin_crud_validates_and_keeps_uploaded_images_consistent(): void
    {
        Storage::fake('public');
        $this->seed();
        $this->post(route('login.store'), ['email' => 'admin@antam.test', 'password' => 'AnTamDemo123!'])
            ->assertRedirect(route('admin.dashboard'));
        $this->post(route('admin.categories.store'), ['name' => 'Danh mục kiểm thử'])
            ->assertRedirect(route('admin.categories.index'));

        $category = Category::where('name', 'Danh mục kiểm thử')->firstOrFail();
        $this->put(route('admin.categories.update', $category), ['name' => 'Danh mục mới'])->assertRedirect();
        $this->post(route('admin.products.store'), ['price' => -99])->assertSessionHasErrors(['category_id', 'name', 'price']);
        $data = [
            'category_id' => $category->id,
            'name' => 'Sản phẩm kiểm thử',
            'sku' => 'TEST-001',
            'price' => 50000,
            'stock' => 10,
            'unit' => 'Hộp',
            'description' => 'Ảnh kiểm thử',
        ];
        $this->post(route('admin.products.store'), $data + ['image' => UploadedFile::fake()->image('sample.jpg', 120, 80), 'image_permission' => '1'])
            ->assertRedirect(route('admin.products.index'));

        $product = Product::where('sku', 'TEST-001')->firstOrFail();
        $originalImage = $product->image;
        Storage::disk('public')->assertExists($originalImage);
        $this->assertSame([640, 640], array_slice(getimagesize(Storage::disk('public')->path($originalImage)), 0, 2));
        $this->get(route('product-image', $product))->assertOk();
        $this->delete(route('admin.categories.destroy', $category))->assertSessionHasErrors('category');
        $this->put(route('admin.products.update', $product), $data + ['image' => UploadedFile::fake()->image('replacement.png'), 'image_permission' => '1'])->assertRedirect();
        Storage::disk('public')->assertMissing($originalImage);
        $replacement = $product->fresh()->image;
        Storage::disk('public')->assertExists($replacement);

        $this->delete(route('admin.products.destroy', $product))->assertRedirect();
        Storage::disk('public')->assertMissing($replacement);
        $this->delete(route('admin.categories.destroy', $category))->assertRedirect();
        $this->assertModelMissing($category);
    }

    public function test_checkout_rechecks_stock_and_preserves_order_details(): void
    {
        $this->seed();
        $user = User::where('email', 'user@antam.test')->firstOrFail();
        $this->actingAs($user);
        $product = Product::where('sku', 'AT-001')->firstOrFail();
        $unavailable = Product::where('sku', 'AT-002')->firstOrFail();

        $this->postJson(route('cart.add', $product))->assertOk()->assertJsonPath('count', 1);
        $this->postJson(route('cart.add', $unavailable))->assertOk()->assertJsonPath('count', 2);
        $unavailable->update(['stock' => 0]);

        $delivery = ['recipient' => 'Demo', 'phone' => '0900000000', 'province' => 'Thành phố Hà Nội', 'address' => 'Địa chỉ mẫu'];
        $this->post(route('orders.store'), $delivery)->assertSessionHasErrors('cart');
        $this->assertDatabaseCount('orders', 0);
        $this->assertSame($product->stock, $product->fresh()->stock);

        $this->delete(route('cart.remove', $unavailable->id))->assertRedirect();
        $this->post(route('orders.store'), $delivery)->assertRedirect(route('orders.index'));
        $this->assertDatabaseHas('orders', ['user_id' => $user->id, 'total' => $product->price]);
        $this->assertDatabaseHas('order_items', ['product_id' => $product->id, 'product_name' => $product->name, 'quantity' => 1]);
        $this->assertSame($product->stock - 1, $product->fresh()->stock);

        $product->delete();
        $this->get(route('orders.index'))->assertOk()->assertSee($product->name);
        $this->actingAs(User::factory()->create())->get(route('orders.index'))->assertOk()->assertDontSee($product->name);
    }

    public function test_provinces_are_cached_and_an_upstream_failure_returns_fallback_status(): void
    {
        $this->actingAs(User::factory()->create());
        Http::fakeSequence()
            ->push([['name' => 'Thành phố Hà Nội']])
            ->pushStatus(503);

        $this->getJson(route('provinces'))->assertOk()->assertExactJson(['Thành phố Hà Nội']);
        $this->getJson(route('provinces'))->assertOk()->assertExactJson(['Thành phố Hà Nội']);
        Http::assertSentCount(1);

        cache()->forget('provinces-v2');
        $this->getJson(route('provinces'))->assertStatus(503);
    }

    public function test_checkout_saves_the_selected_ward_and_shows_order_item_images(): void
    {
        Storage::fake('public');
        $this->seed();
        $customer = User::where('email', 'user@antam.test')->firstOrFail();
        $product = Product::where('sku', 'AT-001')->firstOrFail();
        Storage::disk('public')->put('products/sample.webp', UploadedFile::fake()->image('sample.webp')->get());
        $product->update(['image' => 'products/sample.webp']);
        $this->actingAs($customer)->postJson(route('cart.add', $product))->assertOk();

        $this->get(route('checkout'))->assertOk()->assertSee('name="province_code"', false)
            ->assertSee('name="ward_code"', false)->assertSee($product->imageUrl(), false);
        $this->getJson(route('provinces.wards', ['province' => '01']))->assertOk()
            ->assertJsonCount(126)->assertJsonFragment(['code' => '00004', 'name' => 'Phường Ba Đình']);

        $delivery = [
            'recipient' => 'Khách mẫu', 'phone' => '0900000000', 'address' => '12 Đường Mẫu',
            'province_code' => '01', 'payment_method' => 'cod',
        ];
        $this->from(route('checkout'))->post(route('orders.store'), $delivery + ['ward_code' => '26740'])
            ->assertRedirect(route('checkout'))->assertSessionHasErrors('ward_code');
        $this->assertDatabaseCount('orders', 0);

        $this->post(route('orders.store'), $delivery + ['ward_code' => '00004'])->assertRedirect();
        $order = Order::sole();
        $this->assertSame('Thành phố Hà Nội', $order->province);
        $this->assertSame('Phường Ba Đình', $order->ward);
        $this->get(route('orders.show', $order))->assertOk()
            ->assertSee($product->refresh()->imageUrl(), false)->assertSee('12 Đường Mẫu, Phường Ba Đình, Thành phố Hà Nội');

        $product->delete();
        $this->get(route('orders.show', $order))->assertOk()->assertSee($product->name)->assertSee('images/catalog-general.webp');
    }
}
