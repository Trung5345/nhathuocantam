<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\Promotion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PromotionTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_reviews_current_discount_and_cannot_confirm_a_stale_total(): void
    {
        $this->seed();
        $customer = User::where('role', 'user')->firstOrFail();
        $product = Product::where('sku', 'AT-001')->firstOrFail();
        $promotion = Promotion::create([
            'code' => 'REVIEW10', 'name' => 'Mã thử', 'discount_percent' => 10, 'enabled' => true,
            'starts_on' => now('Asia/Ho_Chi_Minh')->subDay(), 'ends_on' => now('Asia/Ho_Chi_Minh')->addDay(),
        ]);
        $delivery = [
            'recipient' => 'Khách thử', 'phone' => '0900000000', 'province' => 'Hà Nội',
            'address' => 'Địa chỉ mẫu', 'promotion_code' => 'review10', 'payment_method' => 'cod',
        ];

        $this->actingAs($customer)->postJson(route('cart.add', $product))->assertOk();
        $this->from(route('checkout'))->post(route('orders.store'), $delivery + ['quoted_total' => $product->price])
            ->assertSessionHasErrors('promotion_code');
        $this->post(route('checkout.promotion'), $delivery)->assertRedirect(route('checkout'));
        $originalTotal = $product->price - $promotion->discountFor($product->price);
        $this->get(route('checkout'))->assertOk()
            ->assertSee('Khách thử')->assertSee('Cần trả khi nhận hàng')
            ->assertSee('value="'.$originalTotal.'"', false);

        $promotion->update(['discount_percent' => 20]);
        $this->from(route('checkout'))->post(route('orders.store'), $delivery + ['quoted_total' => $originalTotal])
            ->assertSessionHasErrors('cart');
        $this->assertDatabaseCount('orders', 0);
        $currentTotal = $product->price - $promotion->discountFor($product->price);
        $this->get(route('checkout'))->assertOk()->assertSee('value="'.$currentTotal.'"', false);
        $this->post(route('orders.store'), $delivery + ['quoted_total' => $currentTotal])->assertRedirect();
        $this->assertDatabaseHas('orders', ['promotion_code' => 'REVIEW10', 'total' => $currentTotal]);
    }

    public function test_admin_crud_and_checkout_record_the_actual_discount(): void
    {
        $this->seed();
        $admin = User::where('role', 'admin')->firstOrFail();
        $customer = User::where('role', 'user')->firstOrFail();
        $product = Product::where('sku', 'AT-001')->firstOrFail();
        $data = [
            'code' => ' antam10 ',
            'name' => 'Khuyến mãi thử',
            'discount_percent' => 10,
            'starts_on' => now('Asia/Ho_Chi_Minh')->subDay()->toDateString(),
            'ends_on' => now('Asia/Ho_Chi_Minh')->addDay()->toDateString(),
            'enabled' => '1',
        ];
        $this->actingAs($customer)->post(route('admin.promotions.store'), $data)->assertForbidden();
        $this->actingAs($admin)->get(route('admin.promotions.create'))->assertOk();
        $this->post(route('admin.promotions.store'), $data)->assertRedirect(route('admin.promotions.index'));
        $promotion = Promotion::firstOrFail();
        $this->assertSame('ANTAM10', $promotion->code);
        $this->get(route('admin.promotions.edit', $promotion))->assertOk();
        $this->post(route('admin.promotions.store'), array_replace($data, ['code' => 'Antam10']))->assertSessionHasErrors('code');
        $this->put(route('admin.promotions.update', $promotion), array_replace($data, ['enabled' => '0']))->assertRedirect();

        $this->actingAs($customer)->postJson(route('cart.add', $product))->assertOk();
        $this->get(route('checkout'))->assertOk()->assertSee('Mã khuyến mãi');
        $delivery = ['recipient' => 'Demo', 'phone' => '0900000000', 'province' => 'Thành phố Hà Nội',
            'address' => 'Địa chỉ mẫu', 'promotion_code' => 'antam10'];
        $this->post(route('orders.store'), $delivery)->assertSessionHasErrors('promotion_code');
        $this->assertDatabaseCount('orders', 0);
        $this->assertSame($product->stock, $product->fresh()->stock);

        $this->actingAs($admin)->put(route('admin.promotions.update', $promotion), $data)->assertRedirect();
        $this->actingAs($customer)->get(route('home'))->assertSee('ANTAM10')->assertSee('Giảm 10% đơn hàng');
        $this->actingAs($customer)->post(route('orders.store'), $delivery)->assertRedirect(route('orders.index'));
        $order = Order::firstOrFail();
        $this->assertEquals(intdiv($product->price, 10), $order->discount_amount);
        $this->assertEquals($product->price - $order->discount_amount, $order->total);
        $this->assertSame('ANTAM10', $order->promotion_code);

        $staff = User::where('role', 'staff')->firstOrFail();
        $this->startWorkShift($staff);
        $this->actingAs($staff);
        foreach (['confirmed', 'shipping', 'completed'] as $status) {
            $this->patch(route('staff.orders.update', $order), ['status' => $status])->assertRedirect()->assertSessionDoesntHaveErrors();
        }

        $this->actingAs($admin)->get(route('admin.dashboard', ['days' => 14]))->assertOk()
            ->assertViewHas('revenueDays', fn (array $days) => count($days) === 14)
            ->assertViewHas('periodRevenue', fn ($revenue) => $revenue === $order->total)
            ->assertSee('Doanh thu đơn hoàn tất')->assertSee(number_format($order->total, 0, ',', '.').' đ');
        $this->delete(route('admin.promotions.destroy', $promotion))->assertRedirect();
        $this->assertModelMissing($promotion);
        $this->actingAs($customer)->get(route('orders.show', $order))->assertOk()->assertSee('ANTAM10');
    }
}
