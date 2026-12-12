<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class CustomerPasswordTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_reset_password_once_with_the_emailed_link(): void
    {
        Notification::fake();
        $customer = User::factory()->create();
        $this->from(route('password.request'))->post(route('password.email'), ['email' => $customer->email])
            ->assertRedirect(route('password.request'))->assertSessionHas('success');
        Notification::assertSentTo($customer, ResetPassword::class);
        $notification = Notification::sent($customer, ResetPassword::class)->sole();
        $this->get($notification->toMail($customer)->actionUrl)->assertOk()->assertSee('Đặt lại mật khẩu');
        $data = [
            'email' => $customer->email, 'token' => $notification->token,
            'password' => 'MatKhauMoi123', 'password_confirmation' => 'MatKhauMoi123',
        ];
        $this->post(route('password.update'), $data)->assertRedirect(route('login'));
        $this->assertTrue(Hash::check($data['password'], $customer->fresh()->password));
        $this->post(route('password.update'), $data)->assertSessionHasErrors('email');
    }

    public function test_changing_password_requires_current_password_and_invalidates_pending_reset(): void
    {
        $customer = User::factory()->create(['password' => 'MatKhauCu123']);
        $token = Password::createToken($customer);
        $data = ['password' => 'MatKhauMoi123', 'password_confirmation' => 'MatKhauMoi123'];

        $this->actingAs($customer)->patch(route('profile.password.update'), $data + ['current_password' => 'Sai'])
            ->assertSessionHasErrors('current_password');
        $this->patch(route('profile.password.update'), $data + ['current_password' => 'MatKhauCu123'])
            ->assertRedirect(route('profile.show'));
        $this->assertTrue(Hash::check($data['password'], $customer->fresh()->password));
        $this->assertFalse(Password::tokenExists($customer, $token));
        $this->assertAuthenticatedAs($customer);
    }

    public function test_internal_roles_can_request_reset_and_change_password_from_profile(): void
    {
        Notification::fake();
        foreach (['admin', 'staff', 'pharmacist'] as $role) {
            $account = User::factory()->create(['role' => $role, 'password' => 'MatKhauCu123']);
            $this->post(route('password.email'), ['email' => $account->email])->assertSessionHas('success');
            Notification::assertSentTo($account, ResetPassword::class);
            $this->actingAs($account)->get(route('profile.show'))->assertOk()->assertSee(route('profile.password.update'));
            $this->patch(route('profile.password.update'), [
                'current_password' => 'MatKhauCu123', 'password' => 'MatKhauMoi123',
                'password_confirmation' => 'MatKhauMoi123',
            ])->assertRedirect(route('profile.show'));
            $this->assertTrue(Hash::check('MatKhauMoi123', $account->fresh()->password));
            $this->post(route('logout'))->assertRedirect();
        }
    }
}
