<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use App\Services\CatalogImport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SourcedCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_prescriptions_are_blocked_even_if_stocked_or_already_in_the_cart(): void
    {
        $this->seed();
        $product = Product::where('sku', 'AT-001')->firstOrFail();
        $product->update([
            'product_type' => 'prescription', 'online_enabled' => true,
            'source_url' => 'https://example.org/catalog/test', 'source_checked_on' => '2026-12-11',
        ]);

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
        $this->get(route('product-image', $product))->assertRedirect(asset('images/catalog-medicine.webp'));
    }

    public function test_packaging_reference_is_a_link_until_a_product_photo_is_available(): void
    {
        $importer = app(CatalogImport::class);
        $row = collect($importer->read(database_path('data/catalog.json')))->firstWhere('sku', 'DAV-893100217524');
        $importer->import([$row]);
        $product = Product::where('sku', $row['sku'])->firstOrFail();
        $reference = $row['packaging_reference_url'];

        foreach ([route('products.show', $product), route('products.index', ['type' => 'otc'])] as $page) {
            $this->get($page)->assertOk()->assertSee('Xem ảnh bao bì')
                ->assertSee('href="'.$reference.'"', false)->assertDontSee('src="'.$reference.'"', false);
        }

        Storage::fake('public')->put('products/approved.webp', 'sample');
        $product->update(['image' => 'products/approved.webp']);
        $this->get(route('products.show', $product))->assertOk()
            ->assertSee('src="'.$product->imageUrl().'"', false)->assertDontSee('Xem ảnh bao bì');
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

        $drug = Product::where('sku', 'FDA-70518-4819')->firstOrFail();
        $this->get(route('products.show', $drug))->assertOk()
            ->assertSee('Xem tài liệu hướng dẫn sử dụng')
            ->assertSee('https://dailymed.nlm.nih.gov/dailymed/drugInfo.cfm?setid=bfc0607a-44d6-410d-bb81-cd5f0f7098e3')
            ->assertSee('Chưa có thông tin đã đối chiếu.');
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
