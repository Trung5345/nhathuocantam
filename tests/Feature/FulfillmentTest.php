<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FulfillmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_orders_prioritize_active_work_and_can_sort_by_placement_date(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);
        $customer = User::factory()->create();
        $orders = [];
        foreach ([
            'completed' => [OrderStatus::Completed, '2026-12-17 05:00:00'],
            'new_pending' => [OrderStatus::Pending, '2026-12-17 04:00:00'],
            'old_pending' => [OrderStatus::Pending, '2026-12-16 04:00:00'],
            'shipping' => [OrderStatus::Shipping, '2026-12-17 03:00:00'],
        ] as $key => [$status, $createdAt]) {
            $order = new Order($this->delivery() + ['user_id' => $customer->id, 'total' => 15000]);
            $order->forceFill(['status' => $status, 'created_at' => $createdAt])->save();
            $orders[$key] = 'Đơn #'.$order->id;
        }

        $this->actingAs($staff)->get(route('staff.orders.index'))->assertOk()
            ->assertSeeInOrder([$orders['old_pending'], $orders['new_pending'], $orders['shipping'], $orders['completed']]);
        $this->get(route('staff.orders.index', ['sort' => 'newest']))->assertOk()
            ->assertSeeInOrder([$orders['completed'], $orders['new_pending'], $orders['shipping'], $orders['old_pending']]);
        $this->get(route('staff.orders.index', ['status' => 'shipping']))->assertOk()
            ->assertSee($orders['shipping'])->assertDontSee($orders['old_pending']);
    }

    public function test_customer_can_cancel_only_their_pending_order_and_restore_stock_once(): void
    {
        $this->seed();
        $customer = User::where('role', 'user')->firstOrFail();
        $product = Product::where('sku', 'AT-001')->firstOrFail();
        $initialStock = $product->stock;

        $this->actingAs($customer)->postJson(route('cart.add', $product))->assertOk();
        $this->post(route('orders.store'), $this->delivery())->assertRedirect();
        $order = Order::firstOrFail();
        $this->assertSame($initialStock - 1, $product->fresh()->stock);
        $cancel = route('orders.cancel', $order);
        $this->get(route('orders.show', $order))->assertOk()->assertSee($cancel);
        $this->actingAs(User::factory()->create())->post($cancel, ['note' => 'Khác chủ đơn'])->assertForbidden();

        $this->actingAs($customer)->post($cancel)->assertSessionHasErrors('note');
        $this->post($cancel, ['note' => 'Đặt nhầm sản phẩm'])->assertRedirect(route('orders.show', $order));
        $this->post($cancel, ['note' => 'Thử hủy lại'])->assertSessionHasErrors('status');
        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertSame($initialStock, $product->fresh()->stock);
        $this->assertSame(1, $order->statusUpdates()->where('status', OrderStatus::Cancelled)->count());
    }

    public function test_inventory_allocates_earliest_valid_lot_and_cancel_restores_it_once(): void
    {
        $this->seed();
        $staff = User::where('role', 'staff')->firstOrFail();
        $customer = User::where('role', 'user')->firstOrFail();
        $product = Product::where('sku', 'AT-010')->firstOrFail();
        $other = Product::where('sku', 'AT-001')->firstOrFail();
        $soon = now('Asia/Ho_Chi_Minh')->addDays(3)->toDateString();
        $later = now('Asia/Ho_Chi_Minh')->addDays(10)->toDateString();

        $this->actingAs($customer)->post(route('staff.inventory.receive', $product), ['quantity' => 4])->assertForbidden();
        $this->actingAs($staff)->get(route('staff.inventory.index'))->assertOk();
        $this->get(route('staff.inventory.show', $product))->assertOk()->assertDontSee('Số lượng nhập');
        $this->post(route('staff.inventory.receive', $product), ['lot_number' => 'LATER', 'expires_on' => $later, 'quantity' => 4])->assertForbidden();
        $this->startWorkShift($staff);
        $this->post(route('staff.inventory.receive', $product), ['lot_number' => 'LATER', 'expires_on' => $later, 'quantity' => 4])->assertRedirect();
        $this->post(route('staff.inventory.receive', $product), ['lot_number' => 'SOON', 'expires_on' => $soon, 'quantity' => 2])->assertRedirect();
        $this->post(route('staff.inventory.receive', $product), ['lot_number' => 'SOON', 'expires_on' => $later, 'quantity' => 2])->assertSessionHasErrors('lot_number');
        $lot = $product->batches()->where('lot_number', 'SOON')->firstOrFail();
        $this->get(route('staff.inventory.batches.edit', [$other, $lot]))->assertNotFound();
        $this->get(route('staff.inventory.batches.edit', [$product, $lot]))->assertOk();
        $this->patch(route('staff.inventory.batches.update', [$product, $lot]), [
            'lot_number' => 'SOON-EDIT', 'expires_on' => $soon, 'note' => 'Sửa số lô',
        ])->assertRedirect(route('staff.inventory.show', $product));
        $this->assertSame('SOON-EDIT', $lot->fresh()->lot_number);
        $this->post(route('staff.inventory.issue', $other), ['batch_id' => $lot->id, 'quantity' => 1, 'note' => 'Xuất nhầm lô'])->assertSessionHasErrors('batch_id');
        $this->post(route('staff.inventory.issue', $product), ['batch_id' => $lot->id, 'quantity' => 1, 'note' => 'Kiểm thử xuất'])->assertRedirect();
        $this->assertSame(5, $product->fresh()->stock);
        $this->get(route('staff.inventory.show', $product))->assertOk()->assertSee('Kiểm thử xuất');

        $this->actingAs($customer)->postJson(route('cart.add', $product))->assertOk();
        $this->post(route('orders.store'), $this->delivery())->assertRedirect(route('orders.index'));
        $order = Order::firstOrFail();
        $this->assertSame(OrderStatus::Pending, $order->status);
        $this->assertSame(0, $lot->fresh()->quantity);
        $this->assertSame(4, $product->fresh()->stock);
        $this->get(route('orders.show', $order))->assertOk()->assertSee('Chờ xác nhận');
        $this->actingAs(User::factory()->create())->get(route('orders.show', $order))->assertForbidden();

        $this->actingAs($staff)->get(route('staff.orders.index', ['status' => 'pending']))->assertOk()->assertSee('Đơn #'.$order->id);
        $this->get(route('staff.orders.show', $order))->assertOk();
        $this->patch(route('staff.orders.update', $order), ['status' => 'completed'])->assertSessionHasErrors('status');
        $this->patch(route('staff.orders.update', $order), ['status' => 'confirmed'])->assertRedirect();
        $this->travel(4)->days();
        $this->startWorkShift($staff);
        $this->patch(route('staff.orders.update', $order), ['status' => 'shipping'])->assertSessionHasErrors('status');
        $this->patch(route('staff.orders.update', $order), ['status' => 'cancelled'])->assertSessionHasErrors('note');
        $this->patch(route('staff.orders.update', $order), ['status' => 'cancelled', 'note' => 'Khách yêu cầu'])->assertRedirect();
        $this->patch(route('staff.orders.update', $order), ['status' => 'cancelled', 'note' => 'Thử lại'])->assertSessionHasErrors('status');
        $this->assertSame(1, $lot->fresh()->quantity);
        $this->assertSame(5, $product->fresh()->stock);
        $this->assertDatabaseHas('stock_movements', ['order_id' => $order->id, 'kind' => 'return', 'quantity' => 1]);
        $this->assertSame(3, $order->statusUpdates()->count());
        $this->actingAs($customer)->get(route('orders.show', $order))->assertOk()->assertSee('Đã hủy')->assertSee('Khách yêu cầu');
    }

    public function test_expired_lots_cannot_be_purchased_and_can_be_issued_by_staff(): void
    {
        $this->seed();
        $customer = User::where('role', 'user')->firstOrFail();
        $staff = User::where('role', 'staff')->firstOrFail();
        $this->startWorkShift($staff);
        $product = Product::where('sku', 'AT-010')->firstOrFail();
        $today = now('Asia/Ho_Chi_Minh')->toDateString();

        $this->actingAs($staff)->post(route('staff.inventory.receive', $product), [
            'lot_number' => 'SHORT', 'expires_on' => $today, 'quantity' => 2,
        ])->assertRedirect();
        $lot = $product->batches()->firstOrFail();
        $this->actingAs($customer)->postJson(route('cart.add', $product))->assertOk();
        $this->travel(2)->days();
        $this->startWorkShift($staff);
        $this->addCatalogPhoto($product);
        $this->get(route('products.show', $product))->assertOk()->assertSee('Hết hàng');
        $this->post(route('orders.store'), $this->delivery())->assertSessionHasErrors('cart');
        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(2, $lot->fresh()->quantity);
        $this->actingAs($staff)->post(route('staff.inventory.issue', $product), [
            'batch_id' => $lot->id, 'quantity' => 2, 'note' => 'Lô hết hạn',
        ])->assertRedirect();
        $this->assertSame(0, $product->fresh()->stock);
    }

    public function test_failed_delivery_restores_stock_only_after_warehouse_receipt(): void
    {
        $this->seed();
        $customer = User::where('role', 'user')->firstOrFail();
        $staff = User::where('role', 'staff')->firstOrFail();
        $this->startWorkShift($staff);
        $product = Product::where('sku', 'AT-001')->firstOrFail();
        $stock = $product->stock;

        $this->actingAs($customer)->postJson(route('cart.add', $product))->assertOk();
        $this->post(route('orders.store'), $this->delivery())->assertRedirect();
        $order = Order::latest('id')->firstOrFail();
        $update = route('staff.orders.update', $order);
        $this->actingAs($staff)->patch($update, ['status' => 'confirmed'])->assertSessionHasNoErrors();
        $this->patch($update, ['status' => 'shipping'])->assertSessionHasNoErrors();
        $this->patch($update, ['status' => 'delivery_failed'])->assertSessionHasErrors('note');
        $this->patch($update, ['status' => 'delivery_failed', 'note' => 'Giao thất bại'])->assertSessionHasNoErrors();
        $this->assertSame($stock - 1, $product->fresh()->stock);
        $this->patch($update, ['status' => 'returned_warehouse', 'note' => 'Đã kiểm hàng'])->assertSessionHasNoErrors();
        $this->patch($update, ['status' => 'returned_warehouse', 'note' => 'Thử lại'])->assertSessionHasErrors('status');
        $this->assertSame($stock, $product->fresh()->stock);
        $this->assertSame(OrderStatus::ReturnedWarehouse, $order->fresh()->status);
    }

    public function test_inventory_filters_use_sellable_stock(): void
    {
        $this->seed();
        $staff = User::where('role', 'staff')->firstOrFail();
        $this->startWorkShift($staff);
        $product = Product::where('sku', 'AT-010')->firstOrFail();
        $this->actingAs($staff)->post(route('staff.inventory.receive', $product), [
            'lot_number' => 'EXP', 'expires_on' => now('Asia/Ho_Chi_Minh')->toDateString(), 'quantity' => 10,
        ])->assertSessionHasNoErrors();
        $this->travel(2)->days();
        $this->startWorkShift($staff);
        $this->get(route('staff.inventory.index', ['stock' => 'empty', 'q' => $product->sku]))
            ->assertOk()->assertSee($product->sku);
        $this->get(route('staff.inventory.index', ['stock' => 'low', 'q' => $product->sku]))
            ->assertOk()->assertDontSee($product->name);
        $this->post(route('staff.inventory.receive', $product), [
            'lot_number' => 'VALID', 'expires_on' => now('Asia/Ho_Chi_Minh')->addDays(8)->toDateString(), 'quantity' => 2,
        ])->assertSessionHasNoErrors();
        $this->get(route('staff.inventory.index', ['stock' => 'low', 'q' => $product->sku]))
            ->assertOk()->assertSee($product->name);
    }

    public function test_return_receipt_and_refund_are_sequenced_and_cannot_repeat(): void
    {
        $this->seed();
        $customer = User::where('role', 'user')->firstOrFail();
        $staff = User::where('role', 'staff')->firstOrFail();
        $this->startWorkShift($staff);
        $product = Product::where('sku', 'AT-001')->firstOrFail();
        $stock = $product->stock;

        $this->actingAs($customer)->postJson(route('cart.add', $product))->assertOk();
        $this->post(route('orders.store'), $this->delivery())->assertRedirect();
        $order = Order::latest('id')->firstOrFail();
        $this->actingAs($staff);
        foreach (['confirmed', 'shipping', 'completed'] as $status) {
            $this->patch(route('staff.orders.update', $order), ['status' => $status])->assertSessionHasNoErrors();
        }

        $return = $order->returnRequest()->create(['reason' => 'Yêu cầu cũ từ trước khi lưu từng món']);
        $this->actingAs($customer);
        $action = route('staff.returns.update', $return);
        $refund = ['status' => 'refunded', 'refund_amount' => $order->total, 'refund_note' => 'Đối soát thử'];
        $this->patch($action, $refund)->assertForbidden();
        $this->actingAs($staff)->patch($action, ['status' => 'approved', 'resolution' => 'Đồng ý nhận lại hàng'])
            ->assertSessionHasNoErrors();
        $this->patch($action, $refund)->assertSessionHasErrors('status');
        $this->assertSame($stock - 1, $product->fresh()->stock);
        $receipt = ['status' => 'received', 'receipt_note' => 'Đã kiểm hàng', 'restock' => true];
        $this->patch($action, $receipt)->assertSessionHasNoErrors();
        $this->patch($action, $receipt)->assertSessionHasErrors('status');
        $this->assertSame($stock, $product->fresh()->stock);
        $this->patch($action, array_replace($refund, ['refund_amount' => $order->total + 1]))
            ->assertSessionHasErrors('refund_amount');
        $this->patch($action, $refund)->assertSessionHasNoErrors();
        $this->patch($action, $refund)->assertSessionHasErrors('status');
        $this->assertSame('refunded', $return->fresh()->status);
        $this->actingAs($customer)->get(route('orders.show', $order))->assertOk()->assertSee('Số tiền hoàn đã ghi nhận');
    }

    public function test_partial_return_limits_restock_by_lot_and_refund_by_received_value(): void
    {
        $this->seed();
        $staff = User::where('role', 'staff')->firstOrFail();
        $this->startWorkShift($staff);
        $customer = User::where('role', 'user')->firstOrFail();
        $product = Product::where('sku', 'AT-010')->firstOrFail();
        $this->actingAs($staff)->post(route('staff.inventory.receive', $product), [
            'lot_number' => 'RETURN-DEMO', 'quantity' => 3, 'expires_on' => now('Asia/Ho_Chi_Minh')->addDays(5)->toDateString(),
        ])->assertSessionHasNoErrors();

        $this->actingAs($customer)->postJson(route('cart.add', $product), ['quantity' => 2])->assertOk();
        $this->post(route('orders.store'), $this->delivery())->assertSessionHasNoErrors();
        $order = Order::latest('id')->firstOrFail();
        $item = $order->items()->sole();
        $sale = $order->saleMovements()->sole();
        $this->assertSame(2, $item->quantity);
        $this->actingAs($staff);
        foreach (['confirmed', 'shipping', 'completed'] as $status) {
            $this->patch(route('staff.orders.update', $order), ['status' => $status])->assertSessionHasNoErrors();
        }

        $create = route('orders.returns.store', $order);
        $this->actingAs($customer)->get(route('orders.show', $order))->assertOk()->assertSee('Sản phẩm và số lượng muốn trả');
        $this->post($create, ['reason' => 'Thử trả'])->assertSessionHasErrors('quantities');
        $this->post($create, ['reason' => 'Thử trả', 'quantities' => [$item->id + 99 => 1]])->assertSessionHasErrors('quantities');
        $this->post($create, ['reason' => 'Thử trả', 'quantities' => [$item->id => 3]])->assertSessionHasErrors('quantities');
        $this->post($create, ['reason' => 'Thử trả', 'quantities' => [$item->id => 1]])->assertSessionHasNoErrors();
        $return = $order->returnRequest()->sole();
        $action = route('staff.returns.update', $return);
        $this->actingAs($staff)->patch($action, ['status' => 'approved', 'resolution' => 'Đã duyệt'])->assertSessionHasNoErrors();
        $this->get(route('staff.returns.index'))->assertOk()->assertSee('RETURN-DEMO');
        $receipt = ['status' => 'received', 'receipt_note' => 'Đã kiểm hàng', 'received_items' => [$item->id => 1]];
        $this->patch($action, $receipt + ['restock_items' => [$sale->id => 2]])->assertSessionHasErrors('restock_items');
        $this->assertSame(1, $sale->batch->quantity);
        $this->patch($action, $receipt + ['restock_items' => [$sale->id => 1]])->assertSessionHasNoErrors();
        $this->assertSame(2, $sale->batch()->sole()->quantity);

        $refund = ['status' => 'refunded', 'refund_note' => 'Hoàn theo món'];
        $this->patch($action, $refund + ['refund_amount' => $item->price + 1])->assertSessionHasErrors('refund_amount');
        $this->patch($action, $refund + ['refund_amount' => $item->price])->assertSessionHasNoErrors();
        $this->actingAs($customer)->get(route('orders.show', $order))->assertOk()->assertSee('Đã nhận 1');
    }

    private function delivery(): array
    {
        return ['recipient' => 'Demo', 'phone' => '0900000000', 'province' => 'Thành phố Hà Nội', 'address' => 'Địa chỉ mẫu'];
    }
}
