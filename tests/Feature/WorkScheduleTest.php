<?php

namespace Tests\Feature;

use App\Models\Consultation;
use App\Models\User;
use App\Models\WorkShift;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class WorkScheduleTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_assign_multiple_people_and_each_person_sees_their_own_shifts(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $staff = User::factory()->create(['role' => 'staff']);
        $pharmacist = User::factory()->create(['role' => 'pharmacist']);
        $anotherStaff = User::factory()->create(['role' => 'staff']);
        $customer = User::factory()->create();
        $week = ['week' => '2026-12-14'];
        $shift = ['starts_at' => '2026-12-16T05:00', 'ends_at' => '2026-12-16T10:00'];

        $this->actingAs($admin)->get(route('admin.schedule.create', $week))
            ->assertOk()->assertSee($staff->email)->assertSee($pharmacist->email)->assertSee($anotherStaff->email)
            ->assertDontSee($customer->email);

        foreach ([[$staff, 'Kiểm kho'], [$pharmacist, 'Trực tư vấn'], [$anotherStaff, 'Soạn hàng']] as [$person, $note]) {
            $this->post(route('admin.schedule.store'), $shift + ['user_id' => $person->id, 'note' => $note])
                ->assertRedirect(route('admin.schedule.index', $week));
        }

        $this->assertDatabaseHas('work_shifts', ['user_id' => $staff->id, 'starts_at' => '2026-12-15 22:00:00']);
        $this->get(route('admin.schedule.index', $week))->assertOk()
            ->assertSeeInOrder(['Thứ 2', 'Thứ 3', 'Thứ 4', 'Thứ 5', 'Thứ 6', 'Thứ 7', 'Chủ nhật'])
            ->assertSee('Kiểm kho')->assertSee('Trực tư vấn')->assertSee('Soạn hàng');
        $this->actingAs($staff)->get(route('staff.schedule.index', $week))->assertOk()
            ->assertSee('Kiểm kho')->assertSee('16/12/2026 05:00')->assertDontSee('Trực tư vấn')->assertDontSee('Soạn hàng');
        $this->post(route('admin.schedule.store'), $shift + ['user_id' => $staff->id])->assertForbidden();
        $this->actingAs($pharmacist)->get(route('pharmacist.schedule.index', $week))->assertOk()
            ->assertSee('Trực tư vấn')->assertDontSee('Kiểm kho');
        $this->actingAs($customer)->get(route('staff.schedule.index', $week))->assertForbidden();
    }

    public function test_pharmacist_can_read_outside_a_shift_and_process_only_during_the_shift(): void
    {
        $pharmacist = User::factory()->create(['role' => 'pharmacist']);
        $customer = User::factory()->create();
        $consultation = Consultation::create([
            'user_id' => $customer->id, 'subject' => 'Yêu cầu cần xử lý', 'message' => 'Nội dung',
        ]);
        $detail = route('pharmacist.consultations.show', $consultation);
        $claim = route('pharmacist.consultations.claim', $consultation);
        $release = route('pharmacist.consultations.release', $consultation);

        $this->actingAs($pharmacist)->get($detail)->assertOk()->assertDontSee('Tiếp nhận yêu cầu');
        $this->post($claim)->assertForbidden();
        WorkShift::create([
            'user_id' => $pharmacist->id, 'starts_at' => '2026-12-16 01:00:00', 'ends_at' => '2026-12-16 05:00:00',
        ]);
        $this->travelTo(Carbon::parse('2026-12-16 00:59:59', 'UTC'));
        $this->post($claim)->assertForbidden();
        $this->travelTo(Carbon::parse('2026-12-16 01:00:00', 'UTC'));
        $this->get($detail)->assertOk()->assertSee('Tiếp nhận yêu cầu');
        $this->post($claim)->assertRedirect()->assertSessionHasNoErrors();
        $this->travelTo(Carbon::parse('2026-12-16 05:00:00', 'UTC'));
        $this->get($detail)->assertOk()->assertDontSee('Trả ca về hàng chờ');
        $this->post($release, ['handoff_reason' => 'Hết ca'])->assertForbidden();
        $this->assertEquals($pharmacist->id, $consultation->fresh()->assigned_to);
    }

    public function test_admin_can_edit_and_delete_shifts_and_overlaps_are_rejected(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $staff = User::factory()->create(['role' => 'staff']);
        $customer = User::factory()->create();
        $week = ['week' => '2026-12-14'];
        $first = ['user_id' => $staff->id, 'starts_at' => '2026-12-13T22:00', 'ends_at' => '2026-12-14T06:00', 'note' => 'Ca qua đêm'];
        $second = ['user_id' => $staff->id, 'starts_at' => '2026-12-14T06:00', 'ends_at' => '2026-12-14T10:00'];

        $this->actingAs($admin)->post(route('admin.schedule.store'), array_replace($first, ['user_id' => $customer->id]))
            ->assertSessionHasErrors('user_id');
        $this->post(route('admin.schedule.store'), array_replace($first, ['ends_at' => $first['starts_at']]))
            ->assertSessionHasErrors('ends_at');
        $this->post(route('admin.schedule.store'), $first)->assertSessionHasNoErrors();
        $this->post(route('admin.schedule.store'), $second)->assertSessionHasNoErrors();
        $this->get(route('admin.schedule.index', $week))->assertOk()->assertSee('Ca qua đêm');

        $shift = WorkShift::where('note', 'Ca qua đêm')->firstOrFail();
        $this->get(route('admin.schedule.edit', $shift))->assertOk()->assertSee('2026-12-13T22:00');
        $this->patch(route('admin.schedule.update', $shift), array_replace($first, ['ends_at' => '2026-12-14T06:01']))
            ->assertSessionHasErrors('starts_at');
        $this->patch(route('admin.schedule.update', $shift), array_replace($first, ['note' => 'Trực kho']))
            ->assertSessionHasNoErrors();
        $this->delete(route('admin.schedule.destroy', ['shift' => $shift] + $week))
            ->assertRedirect(route('admin.schedule.index', $week));
        $this->assertModelMissing($shift);
        $this->assertDatabaseCount('work_shifts', 1);
    }
}
