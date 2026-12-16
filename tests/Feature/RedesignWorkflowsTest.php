<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Consultation;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\CatalogSubcategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RedesignWorkflowsTest extends TestCase
{
    use RefreshDatabase;

    public function test_equipment_and_vitamin_subcategories_are_linked_and_filter_products(): void
    {
        $this->seed();
        $this->seed(CatalogSubcategorySeeder::class);
        $this->seed(CatalogSubcategorySeeder::class);
        $this->addCatalogPhoto(...Product::whereIn('sku', ['AT-004', 'AT-002'])->get());
        $homepage = $this->get(route('home'))->assertOk();

        foreach ([
            ['Thiết bị & vật tư y tế', 'Nhiệt kế', 'AT-004'],
            ['Vitamin & khoáng chất', 'Vitamin đơn chất', 'AT-002'],
        ] as [$rootName, $childName, $sku]) {
            $root = Category::where('name', $rootName)->firstOrFail();
            $child = $root->children()->where('name', $childName)->firstOrFail();
            $product = Product::where('sku', $sku)->firstOrFail();
            $this->assertEquals($child->id, $product->category_id);

            $childUrl = route('products.index', ['category' => $child->id]);
            $homepage->assertSee($childUrl);
            $this->get($childUrl)->assertOk()->assertSee($product->name);
            $this->get(route('products.index', ['category' => $root->id]))->assertOk()->assertSee($product->name);
        }
    }

    public function test_search_units_cod_and_returns_work_with_role_guards(): void
    {
        $this->seed();
        $product = Product::where('sku', 'AT-001')->firstOrFail();
        $other = Product::where('sku', 'AT-002')->firstOrFail();
        $product->update(['sale_units' => ['Bộ hai hộp' => 2]]);
        $this->addCatalogPhoto($product);
        $this->getJson(route('products.suggestions', ['q' => 'AT-001']))->assertOk()->assertJsonPath('0.name', $product->name);
        $this->get(route('products.index', ['max' => 100]))->assertOk()->assertSee('Không tìm thấy');
        [$user, $staff, $admin] = $this->demoRoles();
        $this->startWorkShift($staff);
        $this->actingAs($user)->patch(route('profile.update'), ['name' => 'Khách cập nhật', 'phone' => '0900000000'])->assertRedirect();
        $this->assertSame('Khách cập nhật', $user->fresh()->name);
        $this->postJson(route('cart.add', $product), ['quantity' => 2, 'sale_unit' => 'Bộ hai hộp'])->assertOk()->assertJsonPath('count', 4);
        $this->postJson(route('cart.add', $other), ['sale_unit' => 'Bịa đơn vị'])->assertUnprocessable();
        $this->post(route('orders.store'), [
            'recipient' => 'Khách mẫu', 'phone' => '0900000000', 'province' => 'Hà Nội', 'address' => 'Địa chỉ mẫu', 'payment_method' => 'cod',
        ])->assertRedirect();
        $order = Order::firstOrFail();
        $this->assertSame('cod', $order->payment_method);
        $this->assertSame(4 * $product->price, $order->total);
        $this->get(route('orders.success', $order))->assertOk()->assertSee('Đặt hàng thành công');
        $this->post(route('orders.returns.store', $order), ['reason' => 'Kiểm thử', 'quantities' => [$order->items()->firstOrFail()->id => 1]])->assertSessionHasErrors('reason');
        $this->get(route('admin.orders.index'))->assertForbidden();

        $this->actingAs($staff)->get(route('staff.orders.index', ['q' => $order->id]))->assertOk()->assertSee('Đơn #'.$order->id);
        foreach (['confirmed', 'shipping', 'completed'] as $status) {
            $this->patch(route('staff.orders.update', $order), ['status' => $status])->assertSessionDoesntHaveErrors();
        }
        $this->actingAs($user)->post(route('orders.returns.store', $order), ['reason' => 'Kiểm thử', 'quantities' => [$order->items()->firstOrFail()->id => 1]])->assertRedirect();
        $return = $order->returnRequest()->firstOrFail();
        $this->patch(route('staff.returns.update', $return), ['status' => 'approved', 'resolution' => 'Đã tiếp nhận'])->assertForbidden();
        $this->actingAs($staff)->patch(route('staff.returns.update', $return), ['status' => 'approved', 'resolution' => 'Đã tiếp nhận'])->assertRedirect();
        $this->actingAs($user)->get(route('orders.show', $order))->assertOk()->assertSee('Đã chấp nhận');

        $this->actingAs($admin)->get(route('admin.orders.show', $order))->assertOk()->assertSee('Thanh toán khi nhận hàng');
        $this->get(route('admin.inventory.index'))->assertOk();
        $this->get(route('admin.report', ['days' => 30]))->assertOk()->assertSee('data-revenue-chart', false);
    }

    public function test_prescription_preview_claim_and_information_exchange(): void
    {
        $this->seed();
        Storage::fake('local');
        [$user, $staff] = $this->demoRoles();
        $pharmacist = User::where('role', 'pharmacist')->firstOrFail();
        $this->startWorkShift($pharmacist);
        $this->actingAs($user)->post(route('consultations.store'), [
            'subject' => 'Kiểm thử', 'message' => 'Đơn mẫu', 'attachment' => UploadedFile::fake()->image('prescription.jpg'),
        ])->assertRedirect();
        $item = Consultation::firstOrFail();
        $preview = route('consultations.preview', $item);
        $this->actingAs($staff)->get($preview)->assertForbidden();
        $this->actingAs($pharmacist)->get($preview)->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $this->post(route('pharmacist.consultations.claim', $item))->assertRedirect();
        $this->post(route('pharmacist.consultations.request-info', $item), ['body' => 'Bổ sung mô tả'])->assertRedirect();
        $this->assertSame('information_needed', $item->fresh()->workflow_status);
        $this->actingAs($user)->get(route('consultations.show', $item))->assertOk()->assertSee('Tệp bổ sung');
        $this->post(route('consultations.supplement', $item), [])->assertSessionHasErrors('body');
        $this->post(route('consultations.supplement', $item), [
            'body' => 'Mô tả bổ sung', 'attachment' => UploadedFile::fake()->image('clear-prescription.jpg'),
        ])->assertRedirect();
        $message = $item->messages()->where('kind', 'supplement')->firstOrFail();
        Storage::disk('local')->assertExists($message->attachment);
        $link = route('consultations.supplement.attachment', [$item, $message]);
        $this->get($link)->assertDownload();
        $other = User::factory()->create();
        $this->actingAs($other)->get($link)->assertForbidden();
        $otherItem = Consultation::create(['user_id' => $other->id, 'subject' => 'Khác', 'message' => 'Thử']);
        $this->get(route('consultations.supplement.attachment', [$otherItem, $message]))->assertNotFound();
        $this->actingAs($pharmacist)->get($link)->assertDownload();
        $this->get(route('pharmacist.consultations.show', $item))->assertOk()->assertSee('Mô tả bổ sung')->assertSee($link);
        $this->patch(route('pharmacist.consultations.respond', $item), ['response' => 'Phản hồi mô phỏng'])->assertRedirect();
        $this->assertSame('answered', $item->fresh()->workflow_status);
    }

    public function test_admin_catalogue_modules_and_gallery_media_are_functional(): void
    {
        $this->seed();
        Storage::fake('public');
        [$user, , $admin] = $this->demoRoles();
        $this->actingAs($user)->get(route('admin.suppliers.index'))->assertForbidden();
        $this->actingAs($admin);
        foreach (['brands', 'suppliers'] as $module) {
            $this->get(route('admin.'.$module.'.index'))->assertOk();
            $this->post(route('admin.'.$module.'.store'), ['name' => 'Bản ghi thử'])->assertRedirect(route('admin.'.$module.'.index'));
        }
        $this->post(route('admin.articles.store'), [
            'title' => 'Bài mẫu', 'slug' => 'bai-mau', 'topic' => 'Hô hấp', 'excerpt' => 'Tóm tắt thử', 'body' => 'Nội dung thử', 'published' => 1,
        ])->assertRedirect(route('admin.articles.index'));
        $this->get(route('articles.show', 'bai-mau'))->assertOk()->assertSee('Nội dung thử');
        $product = Product::where('sku', 'AT-001')->firstOrFail();
        $this->put(route('admin.products.update', $product), $product->only(['name', 'sku', 'category_id', 'stock', 'price', 'unit', 'description']) + [
            'gallery' => [UploadedFile::fake()->image('side.jpg')], 'image_permission' => '1', 'sale_units_text' => 'Bộ 2 | 2',
        ])->assertRedirect(route('admin.products.index'));
        $photo = $product->photos()->firstOrFail();
        $photoUrl = route('product-gallery-image', [$product, $photo], false);
        $this->get(route('product-gallery-image', [$product, $photo]))->assertOk();
        $this->get(route('product-image', $product))->assertRedirect($photoUrl);
        $this->actingAs($user)->get(route('products.show', $product))->assertOk()
            ->assertSee('Bộ 2')->assertSee('src="'.$photoUrl.'"', false)->assertDontSee('Chưa có ảnh sản phẩm của '.$product->name);
        $this->get(route('products.index', ['q' => $product->sku]))->assertOk()->assertSee('src="'.$photoUrl.'"', false);
    }

    private function demoRoles(): array
    {
        return array_map(fn ($role) => User::where('role', $role)->firstOrFail(), ['user', 'staff', 'admin']);
    }
}
