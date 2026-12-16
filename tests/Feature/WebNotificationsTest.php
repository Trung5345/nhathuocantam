<?php

namespace Tests\Feature;

use App\Events\NotificationInboxUpdated;
use App\Models\Consultation;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\WebNotifications;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class WebNotificationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_four_roles_receive_notices_from_their_workflows(): void
    {
        $this->seed();
        Event::fake([NotificationInboxUpdated::class]);
        $accounts = User::all()->keyBy('role');
        $this->startWorkShift($accounts['pharmacist']);
        $customer = $accounts['user'];
        $product = Product::where('sku', 'AT-001')->firstOrFail();

        $this->actingAs($customer)->postJson(route('cart.add', $product))->assertOk();
        $this->post(route('orders.store'), [
            'recipient' => 'Khách mua hàng', 'phone' => '0912345678',
            'province' => 'Hà Nội', 'address' => 'Địa chỉ thử',
        ])->assertRedirect();
        $order = Order::firstOrFail();
        $this->getJson(route('notifications.index'))->assertOk()->assertJsonPath('items.0.title', 'Đặt hàng thành công');

        foreach (['staff', 'admin'] as $role) {
            $this->actingAs($accounts[$role])->getJson(route('notifications.index'))->assertOk()
                ->assertJsonPath('items.0.url', route($role.'.orders.show', $order, false));
        }

        $this->actingAs($customer)->post(route('consultations.store'), [
            'subject' => 'Tiêu đề riêng', 'message' => 'Nội dung riêng',
        ])->assertRedirect();
        $consultation = Consultation::firstOrFail();
        $this->actingAs($accounts['pharmacist'])->getJson(route('notifications.index'))->assertOk()
            ->assertJsonPath('items.0.url', route('pharmacist.consultations.show', $consultation, false))
            ->assertDontSee('Nội dung riêng');
        $this->patch(route('pharmacist.consultations.respond', $consultation), ['response' => 'Phản hồi thử'])->assertRedirect();
        $this->actingAs($customer)->getJson(route('notifications.index'))->assertOk()->assertJsonPath('unread', 2);
        $this->get(route('notifications.index'))->assertOk()->assertSee('Dược sĩ đã phản hồi');
        $pharmacistNotice = $accounts['pharmacist']->notifications()->sole();
        Event::assertDispatched(NotificationInboxUpdated::class, function ($event) use ($accounts, $pharmacistNotice) {
            return $event->broadcastOn()[0]->name === 'private-notifications.'.$accounts['pharmacist']->id
                && $event->broadcastWith() === ['notice_key' => $pharmacistNotice->data['notice_key']];
        });
    }

    public function test_inbox_and_socket_channels_are_scoped_to_the_signed_in_account(): void
    {
        $customer = User::factory()->create();
        $other = User::factory()->create();
        app(WebNotifications::class)->send([$customer->id], 'Thông báo mẫu', 'Nội dung mẫu', '/ho-so');
        $notice = $customer->notifications()->sole();
        $liveRoute = route('notifications.index', ['events' => [$notice->data['notice_key']]]);

        $this->actingAs($other)->getJson(route('notifications.index'))->assertJsonPath('unread', 0);
        $this->getJson($liveRoute)->assertJsonCount(0, 'live');
        $this->patchJson(route('notifications.read', $notice->id))->assertNotFound();
        $this->actingAs($customer)->getJson(route('notifications.index'))->assertJsonCount(0, 'live');
        $this->getJson($liveRoute)->assertJsonPath('live.0.id', $notice->id)->assertJsonPath('live.0.title', 'Thông báo mẫu');
        $this->patchJson(route('notifications.read', $notice->id))->assertNoContent();
        $this->getJson($liveRoute)->assertJsonCount(0, 'live');
        $this->getJson(route('notifications.index'))->assertJsonPath('unread', 0);
        app(WebNotifications::class)->send([$customer->id], 'Thông báo mới', 'Nội dung mẫu', '/ho-so');
        $this->patchJson(route('notifications.read-all'))->assertNoContent();
        $this->getJson(route('notifications.index'))->assertJsonPath('unread', 0);

        config([
            'broadcasting.default' => 'reverb',
            'broadcasting.connections.reverb.key' => 'test-key',
            'broadcasting.connections.reverb.secret' => 'test-secret',
            'broadcasting.connections.reverb.app_id' => 'test-id',
        ]);
        require base_path('routes/channels.php');
        $this->postJson('/broadcasting/auth', [
            'socket_id' => '100.200', 'channel_name' => 'private-notifications.'.$other->id,
        ])->assertForbidden();
        $this->postJson('/broadcasting/auth', [
            'socket_id' => '100.200', 'channel_name' => 'private-notifications.'.$customer->id,
        ])->assertOk()->assertJsonStructure(['auth']);
    }
}
