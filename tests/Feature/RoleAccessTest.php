<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Database\Seeders\DemoAccountSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_four_demo_accounts_sign_in_to_their_own_dashboards(): void
    {
        $this->seed(DemoAccountSeeder::class);
        foreach (Role::cases() as $role) {
            $this->post(route('login.store'), [
                'email' => $role->value.'@antam.test',
                'password' => 'AnTamDemo123!',
            ])->assertRedirect(route($role->dashboard()));
            $this->get(route($role->dashboard()))->assertOk();
            foreach (Role::cases() as $other) {
                if ($other !== $role) {
                    $this->get(route($other->dashboard()))->assertForbidden();
                }
            }
            $this->post(route('logout'))->assertRedirect(route('home'));
        }

        foreach (Role::cases() as $role) {
            $this->get(route($role->dashboard()))->assertRedirect(route('login'));
        }
    }

    public function test_only_admin_creates_internal_accounts_and_changes_roles(): void
    {
        $this->seed(DemoAccountSeeder::class);
        $admin = User::where('role', 'admin')->firstOrFail();
        $customer = User::where('role', 'user')->firstOrFail();
        $data = ['name' => 'NV thử', 'email' => 'nv@example.com', 'role' => 'staff',
            'password' => 'Password123!', 'password_confirmation' => 'Password123!'];

        foreach (User::where('role', '!=', 'admin')->get() as $account) {
            $this->actingAs($account)->post(route('admin.accounts.store'), $data)->assertForbidden();
            $this->patch(route('admin.accounts.update', $customer), ['role' => 'admin'])->assertForbidden();
            $this->get(route('admin.accounts.role-changes'))->assertForbidden();
            $this->get(route('admin.report.export'))->assertForbidden();
        }
        $this->assertDatabaseMissing('users', ['email' => $data['email']]);

        $this->actingAs($admin)->get(route('admin.accounts.index'))->assertOk();
        $this->get(route('admin.accounts.create'))->assertOk();
        $this->post(route('admin.accounts.store'), $data)->assertRedirect(route('admin.accounts.index'));
        $created = User::where('email', $data['email'])->firstOrFail();
        $this->assertSame('staff', $created->role);
        $this->patch(route('admin.accounts.update', $created), ['role' => 'pharmacist'])->assertRedirect();
        $this->assertSame('pharmacist', $created->fresh()->role);
        $this->patch(route('admin.accounts.update', $created), ['role' => 'pharmacist'])->assertRedirect();
        $this->patch(route('admin.accounts.update', $admin), ['role' => 'user'])->assertForbidden();
        $this->assertDatabaseCount('account_role_changes', 1);
        $this->assertDatabaseHas('account_role_changes', [
            'actor_id' => $admin->id,
            'actor_email' => $admin->email,
            'account_id' => $created->id,
            'account_email' => $created->email,
            'previous_role' => 'staff',
            'new_role' => 'pharmacist',
        ]);
        $this->get(route('admin.accounts.role-changes'))->assertOk()->assertSeeInOrder([
            $admin->email, $created->email, 'Nhân viên', 'Dược sĩ',
        ]);

        $this->seed(DemoAccountSeeder::class);
        $this->assertSame('pharmacist', $created->fresh()->role);
        $this->assertDatabaseCount('users', 5);
    }

    public function test_customer_navigation_is_shared_by_customer_account_pages(): void
    {
        $this->seed(DemoAccountSeeder::class);
        $this->get(route('cart.index'))->assertOk()->assertDontSee('id="customer-menu"', false);

        $customer = User::where('role', 'user')->firstOrFail();
        $this->actingAs($customer);

        foreach (['user.dashboard', 'profile.show', 'orders.index', 'consultations.index', 'consultations.create', 'cart.index'] as $page) {
            $response = $this->get(route($page))->assertOk()->assertSee('id="customer-menu"', false);
            $this->assertMatchesRegularExpression(
                '/href="'.preg_quote(route($page), '/').'"\s+aria-current="page"/',
                $response->getContent(),
            );
        }

        $this->get(route('products.index'))->assertOk()->assertDontSee('id="customer-menu"', false);

        $admin = User::where('role', 'admin')->firstOrFail();
        $this->actingAs($admin)->get(route('profile.show'))->assertOk()
            ->assertSee('workspace-sidebar')->assertDontSee('id="customer-menu"', false);
    }

    public function test_work_profiles_are_read_only_and_admin_updates_preserve_account_identity(): void
    {
        $this->seed(DemoAccountSeeder::class);
        $customer = User::where('role', 'user')->firstOrFail();
        $admin = User::where('role', 'admin')->firstOrFail();
        $details = [
            'name' => 'Tài khoản ca sáng',
            'phone' => '0901234567',
            'department' => 'Kho hàng',
            'work_location' => 'Kho An Tâm',
            'work_extension' => '025',
        ];

        foreach (['staff' => 'NV', 'pharmacist' => 'DS'] as $role => $prefix) {
            $account = User::where('role', $role)->firstOrFail();
            $code = sprintf('%s-%05d', $prefix, $account->id);
            $this->actingAs($account)->get(route('profile.show'))
                ->assertOk()->assertViewIs('account.work-profile')->assertSee('Thông tin công việc')
                ->assertSee($account->email)->assertSee($code)->assertDontSee('Lưu hồ sơ');
            $this->patch(route('profile.update'), $details)->assertForbidden();
            $this->patch(route('admin.accounts.profile.update', $account), $details)->assertForbidden();

            $this->actingAs($admin)->get(route('admin.accounts.index'))->assertOk()
                ->assertSee(route('admin.accounts.profile.edit', $account));
            $this->get(route('admin.accounts.profile.edit', $account))->assertOk()->assertSee('Lưu hồ sơ');
            $this->patch(route('admin.accounts.profile.update', $account), array_replace($details, ['work_extension' => 'abc']))
                ->assertSessionHasErrors('work_extension');
            $this->patch(route('admin.accounts.profile.update', $account), $details + ['role' => 'admin', 'email' => 'other@example.com'])
                ->assertRedirect()->assertSessionHasNoErrors();
            $this->assertDatabaseHas('users', ['id' => $account->id, 'role' => $role, 'email' => $account->email] + $details);
            $this->actingAs($account->fresh())->get(route('profile.show'))->assertOk()->assertSee('Kho An Tâm')->assertSee('025');
        }

        $this->actingAs($admin)->patch(route('admin.accounts.profile.update', $customer), $details)->assertForbidden();
        $this->actingAs($customer)->patch(route('profile.update'), $details)->assertRedirect();
        $this->assertNull($customer->fresh()->department);
        $this->get(route('profile.show'))->assertOk()->assertDontSee('Thông tin công việc');
    }
}
