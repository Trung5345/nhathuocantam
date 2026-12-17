<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\CatalogImport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SourcedCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_foreign_reference_price_displays_without_making_a_prescription_purchasable(): void
    {
        $this->seed();
        $product = Product::where('sku', 'AT-001')->firstOrFail();
        $product->update(['sku' => 'FDA-59630-711', 'product_type' => 'prescription', 'price' => 0, 'price_kind' => 'missing']);
        $this->addCatalogPhoto($product);

        $this->get(route('products.show', $product))->assertOk()
            ->assertSee('7.090 JPY')
            ->assertSee('Giá tham khảo tại Nhật Bản')
            ->assertSee('Nguồn giá tham khảo nước ngoài');
        $this->get(route('products.index', ['q' => $product->name]))->assertOk()
            ->assertSee('7.090 JPY');
        $this->postJson(route('cart.add', $product))->assertUnprocessable();
    }

    public function test_prescriptions_are_blocked_even_if_stocked_or_already_in_the_cart(): void
    {
        $this->seed();
        $product = Product::where('sku', 'AT-001')->firstOrFail();
        $product->update([
            'product_type' => 'prescription', 'online_enabled' => true,
            'source_url' => 'https://example.org/catalog/test', 'source_checked_on' => '2026-12-11',
        ]);
        $this->get(route('product-image', $product))->assertRedirect(asset('images/catalog-medicine.webp'));
        $this->addCatalogPhoto($product);

        $this->get(route('products.show', $product))->assertOk()
            ->assertSee('Thuốc kê đơn')->assertDontSee('Thêm vào giỏ');
        $this->postJson(route('cart.add', $product))->assertUnprocessable()->assertJsonValidationErrors('quantity');

        $customer = User::where('role', 'user')->firstOrFail();
        $this->actingAs($customer)->withSession(['cart' => [$product->id => 1]]);
        $this->patchJson(route('cart.update', $product), ['quantity' => 2])->assertUnprocessable();
        $this->get(route('checkout'))->assertRedirect(route('cart.index'));
        $this->post(route('orders.store'), [
            'recipient' => 'Demo', 'phone' => '0900000000', 'province' => 'Thành phố Hà Nội', 'address' => 'Địa chỉ mẫu',
        ])->assertSessionHasErrors('cart');
        $this->assertDatabaseCount('orders', 0);
        $this->assertSame($product->stock, $product->fresh()->stock);

        $this->get(route('pharmacist.catalog.index'))->assertForbidden();
        $this->actingAs(User::where('role', 'pharmacist')->firstOrFail())
            ->get(route('pharmacist.catalog.index', ['q' => $product->sku]))->assertOk()->assertSee($product->name);
        $this->get(route('pharmacist.catalog.show', $product))->assertOk()->assertSee($product->source_url);
    }

    public function test_packaging_reference_is_a_link_until_a_product_photo_is_available(): void
    {
        $importer = app(CatalogImport::class);
        $row = collect($importer->read(database_path('data/catalog.json')))->firstWhere('sku', 'DAV-893100217524');
        $importer->import([Arr::except($row, ['image', 'image_source_url', 'image_license', 'image_credit'])]);
        $product = Product::where('sku', $row['sku'])->firstOrFail();
        $reference = $row['packaging_reference_url'];

        $catalog = route('products.index', ['type' => 'otc', 'q' => $product->sku]);
        $suggestions = route('products.suggestions', ['q' => $product->sku]);
        $this->get($catalog)->assertOk()->assertDontSee(route('products.show', $product));
        $this->getJson($suggestions)->assertExactJson([]);
        $this->get(route('products.show', $product))->assertNotFound();
        $this->seed(\Database\Seeders\DemoAccountSeeder::class);
        $this->actingAs(User::where('role', 'admin')->firstOrFail())
            ->get(route('products.show', $product))->assertOk()->assertSee('Xem ảnh bao bì')
            ->assertSee('href="'.$reference.'"', false)->assertDontSee('src="'.$reference.'"', false);
        $this->post(route('logout'))->assertRedirect();

        Storage::fake('local')->put('product-images/approved.webp', 'sample');
        $product->photos()->create(['path' => 'product-images/approved.webp']);
        $product->unsetRelation('photos');
        $this->get($catalog)->assertOk()->assertSee(route('products.show', $product));
        $this->getJson($suggestions)->assertJsonPath('0.name', $product->name);
        $this->get(route('products.show', $product))->assertOk()
            ->assertSee('src="'.$product->imageUrl().'"', false)->assertDontSee('Xem ảnh bao bì');
        Storage::disk('local')->delete('product-images/approved.webp');
        $this->getJson($suggestions)->assertExactJson([]);
        $this->get(route('products.show', $product))->assertNotFound();
    }

    public function test_product_information_keeps_source_credit_in_a_disclosure(): void
    {
        $this->seed();
        $product = Product::where('sku', 'AT-001')->firstOrFail();
        $product->update([
            'product_type' => 'non_drug', 'ingredients' => 'Aqua', 'directions' => 'Xả kỹ với nước.',
            'contraindications' => 'Tránh tiếp xúc với mắt.', 'source_url' => 'https://example.org/product',
            'image_license' => 'CC BY-SA 4.0', 'image_credit' => 'Nguồn ảnh thử',
        ]);
        $this->addCatalogPhoto($product);
        $page = $this->get(route('products.show', $product))->assertOk()
            ->assertSeeInOrder(['Thông tin sản phẩm', 'Thành phần', 'Aqua', 'Cách sử dụng', 'Lưu ý', 'Nguồn thông tin và ghi công'])
            ->assertSee('href="#san-pham-tac-dung-phu"', false)
            ->assertSee('Phản ứng khi sử dụng')
            ->assertSee('Chưa có thông tin đã đối chiếu.')
            ->assertDontSee('Chống chỉ định')->assertDontSee('nén WebP');
        $this->assertMatchesRegularExpression(
            '#<details class="catalog-sources"\s*>.*Nguồn ảnh thử.*</details>#s',
            $page->getContent(),
        );
    }

    public function test_drug_information_sections_render_verified_catalog_data(): void
    {
        $this->seed(\Database\Seeders\CatalogSeeder::class);
        $fields = ['description', 'ingredients', 'indications', 'directions', 'side_effects', 'contraindications', 'warnings', 'storage_instructions'];

        foreach (['DAV-539100184523', 'DAV-300100011324', 'DAV-893100217524'] as $sku) {
            $product = Product::where('sku', $sku)->firstOrFail();
            $page = $this->get(route('products.show', $product))->assertOk()
                ->assertSee('href="#san-pham-tac-dung-phu"', false)
                ->assertSee('id="san-pham-tac-dung-phu"', false)
                ->assertSee('data-product-font="large"', false)
                ->assertDontSee('Chưa có thông tin đã đối chiếu.');

            foreach ($fields as $field) {
                $this->assertNotEmpty($product->{$field}, $sku.' '.$field);
                $page->assertSee($product->{$field});
            }
        }

        $acyclovir = Product::where('sku', 'DAV-893100103726')->firstOrFail();
        $this->get(route('products.index', ['q' => $acyclovir->sku]))->assertOk()
            ->assertSee($acyclovir->ingredients)
            ->assertSee($acyclovir->dosage_form)
            ->assertSee('32.000 ₫')
            ->assertSee('Giá bán')
            ->assertDontSee('Chưa có giá')
            ->assertSee('Chọn mua')
            ->assertSee(route('products.show', $acyclovir).'#catalog-details-title');
        $this->get(route('products.show', $acyclovir))->assertOk()
            ->assertSee($acyclovir->indications)
            ->assertSee($acyclovir->information_source_url);

        $drug = Product::where('sku', 'FDA-70518-4819')->firstOrFail();
        $this->get(route('products.show', $drug))->assertOk()
            ->assertSee('Xem tài liệu hướng dẫn sử dụng')
            ->assertSee('https://dailymed.nlm.nih.gov/dailymed/drugInfo.cfm?setid=bfc0607a-44d6-410d-bb81-cd5f0f7098e3')
            ->assertSee('tâm thần phân liệt')
            ->assertSee('bồn chồn khó ngồi yên')
            ->assertDontSee('Chưa có thông tin đã đối chiếu.');

        $shampoo = Product::where('sku', 'OBF-6001067089315')->firstOrFail();
        $this->get(route('products.show', $shampoo))->assertOk()
            ->assertSee('Climbazole')
            ->assertSee('Làm ướt tóc')
            ->assertDontSee('Chưa có thông tin đã đối chiếu.');
    }

    public function test_customer_can_order_a_seeded_otc_product_at_the_displayed_price(): void
    {
        $this->seed(\Database\Seeders\CatalogSeeder::class);
        $product = Product::where('sku', 'DAV-893100109626')->firstOrFail();
        $outOfStock = Product::where('sku', 'FDA-58602-881')->firstOrFail();
        $customer = User::where('role', 'user')->firstOrFail();
        $stock = $product->stock;

        $this->get(route('products.index', ['q' => $outOfStock->sku]))
            ->assertOk()->assertSee($outOfStock->name)->assertSee('Hết hàng')
            ->assertDontSee('Chỉ dùng để tra cứu')->assertDontSee('Chọn mua');
        $this->actingAs($customer);
        foreach (['DAV-893101112726', 'DAV-893100119426', 'DAV-893100106626'] as $sku) {
            $restricted = Product::where('sku', $sku)->firstOrFail();
            $this->postJson(route('cart.add', $restricted), ['quantity' => 1])->assertUnprocessable();
        }
        $this->postJson(route('cart.add', $product), ['quantity' => 2])->assertOk();
        $this->get(route('checkout'))->assertOk()->assertSee($product->name)->assertSee('160.000');
        $this->post(route('orders.store'), [
            'recipient' => 'Khách mẫu', 'phone' => '0900000000', 'address' => '12 Đường Mẫu',
            'province_code' => '01', 'ward_code' => '00004', 'payment_method' => 'cod',
        ])->assertRedirect();

        $this->assertDatabaseHas('order_items', ['product_id' => $product->id, 'quantity' => 2, 'price' => 80000]);
        $this->assertSame(160000, (int) Order::latest('id')->firstOrFail()->total);
        $this->assertSame($stock - 2, $product->refresh()->stock);

        $this->seed(\Database\Seeders\ProductBatchSeeder::class);
        $this->assertSame($stock - 2, $product->refresh()->stock);
        $this->assertSame(1, $product->batches()->count());
    }

    public function test_csv_json_upsert_and_bad_rows_do_not_leave_partial_data(): void
    {
        $disk = Storage::fake('local');
        $disk->put('sample.csv', "sku,name,category,brand,product_type,source_url,source_checked_on,unit,price,price_kind,online_enabled\n".
            "CAT-TEST,Sản phẩm thử,Dữ liệu thử,Nhãn thử,non_drug,https://example.org/product,2026-12-11,Hộp,30000,simulated,1\n");
        $importer = app(CatalogImport::class);
        $row = $importer->read($disk->path('sample.csv'))[0];
        $this->artisan('catalog:import', ['path' => $disk->path('sample.csv')])->assertSuccessful();
        $product = Product::where('sku', 'CAT-TEST')->firstOrFail();
        $this->assertTrue($product->canBuyOnline());
        $this->assertSame('Nhãn thử', $product->brand->name);
        $product->update(['stock' => 14]);

        $row['name'] = 'Tên sau cập nhật';
        $disk->put('sample.json', json_encode([$row], JSON_THROW_ON_ERROR));
        $this->artisan('catalog:import', ['path' => $disk->path('sample.json')])->assertSuccessful();
        $this->assertSame('Tên sau cập nhật', $product->fresh()->name);
        $this->assertSame(14, $product->fresh()->stock);
        $this->assertDatabaseCount('products', 1);

        $valid = array_replace($row, ['sku' => 'CAT-VALID']);
        $invalid = array_replace($row, ['sku' => 'CAT-BAD', 'price_kind' => 'reference']);
        $disk->put('bad.json', json_encode([$valid, $invalid], JSON_THROW_ON_ERROR));
        $this->artisan('catalog:import', ['path' => $disk->path('bad.json')])->assertFailed();
        $this->assertDatabaseCount('products', 1);
    }

    public function test_batch_photo_import_fills_only_missing_photos_and_preserves_product_data(): void
    {
        $this->seed();
        $disk = Storage::fake('local');
        $public = Storage::fake('public');
        $product = Product::where('sku', 'AT-001')->firstOrFail();
        $file = 'products/approved-photo.webp';
        $image = imagecreatetruecolor(640, 640);
        ob_start();
        imagewebp($image);
        $public->put($file, ob_get_clean());
        $row = [
            'sku' => 'at-001', 'image' => $file, 'image_license' => 'Ảnh do chủ sở hữu cho phép',
            'image_credit' => 'Tác giả kiểm thử', 'price' => 1, 'stock' => 0,
        ];
        $batch = $disk->path('photos.json');
        $disk->put('photos.json', json_encode([$row, array_replace($row, ['sku' => 'UNKNOWN'])], JSON_THROW_ON_ERROR));
        $this->artisan('catalog:import', ['path' => $batch, '--photos-only' => true])->assertFailed();
        $this->assertSame($product->image, $product->fresh()->image);

        $disk->put('photos.json', json_encode([$row], JSON_THROW_ON_ERROR));
        $this->artisan('catalog:import', ['path' => $batch, '--photos-only' => true])->assertSuccessful();
        $current = $product->fresh();
        $this->assertSame($file, $current->image);
        $this->assertSame($product->price, $current->price);
        $this->assertSame($product->stock, $current->stock);
        $this->get(route('product-image', $current))->assertOk();

        $disk->put('photos.json', json_encode([array_replace($row, ['image_credit' => 'Ghi công khác'])], JSON_THROW_ON_ERROR));
        $this->artisan('catalog:import', ['path' => $batch, '--photos-only' => true])->assertSuccessful();
        $this->assertSame($row['image_credit'], $product->fresh()->image_credit);
    }
}
