<?php

namespace Tests\Feature;

use App\Models\Consultation;
use App\Models\User;
use Database\Seeders\DemoAccountSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ConsultationTest extends TestCase
{
    use RefreshDatabase;

    public function test_requesting_information_opens_the_customer_form_and_can_reopen_a_completed_case(): void
    {
        $customer = User::factory()->create();
        $pharmacist = User::factory()->create(['role' => 'pharmacist']);
        $other = User::factory()->create(['role' => 'pharmacist']);
        $this->startWorkShift($pharmacist, $other);
        $case = Consultation::create(['user_id' => $customer->id, 'subject' => 'Yêu cầu cần bổ sung', 'message' => 'Nội dung ban đầu']);
        $respond = route('pharmacist.consultations.respond', $case);
        $view = route('consultations.show', $case);
        $supplement = route('consultations.supplement', $case);

        $this->actingAs($pharmacist)->post(route('pharmacist.consultations.claim', $case))->assertSessionHasNoErrors();
        $this->patch($respond, ['intent' => 'request_information', 'response' => 'Xin gửi thêm thông tin'])
            ->assertSessionHasNoErrors();
        $this->assertSame('information_needed', $case->fresh()->workflow_status);
        $this->assertNull($case->fresh()->reviewed_at);
        $this->patch($respond, ['intent' => 'complete', 'response' => 'Gửi trước khi khách bổ sung'])
            ->assertSessionHasErrors('response');

        $this->actingAs($customer)->get($view)->assertOk()
            ->assertSee('Chờ bổ sung')->assertSee('Xin gửi thêm thông tin')->assertSee($supplement);
        $this->post($supplement, ['body' => 'Thông tin khách bổ sung'])->assertSessionHasNoErrors();
        $this->assertSame('processing', $case->fresh()->workflow_status);

        $this->actingAs($pharmacist)->patch($respond, ['intent' => 'complete', 'response' => 'Kết quả lần đầu'])
            ->assertSessionHasNoErrors();
        $this->assertSame('answered', $case->fresh()->workflow_status);
        $this->actingAs($other)->patch($respond, ['intent' => 'request_information', 'response' => 'Không được mở ca khác'])
            ->assertSessionHasErrors('body');

        $this->actingAs($pharmacist)->patch($respond, ['intent' => 'request_information', 'response' => 'Vui lòng bổ sung lần nữa'])
            ->assertSessionHasNoErrors();
        $this->assertSame('information_needed', $case->fresh()->workflow_status);
        $this->assertNull($case->fresh()->reviewed_at);
        $this->actingAs($customer)->get($view)->assertOk()
            ->assertSee('Phản hồi trước của dược sĩ')->assertSee('Kết quả lần đầu')
            ->assertSee('Vui lòng bổ sung lần nữa')->assertSee($supplement);
    }

    public function test_prescription_access_and_pharmacist_response_are_restricted(): void
    {
        $this->seed(DemoAccountSeeder::class);
        Storage::fake('local');
        $customer = User::where('role', 'user')->firstOrFail();
        $pharmacist = User::where('role', 'pharmacist')->firstOrFail();
        $this->startWorkShift($pharmacist);

        $this->actingAs($customer)->get(route('consultations.create'))->assertOk();
        $this->post(route('consultations.store'), ['subject' => 'Thiếu nội dung'])->assertSessionHasErrors('message');
        $this->post(route('consultations.store'), [
            'subject' => 'Yêu cầu mẫu',
            'message' => 'Nội dung kiểm thử',
            'attachment' => UploadedFile::fake()->image('don-thuoc.png'),
            'user_id' => $pharmacist->id,
        ])->assertRedirect();
        $consultation = Consultation::firstOrFail();
        $this->assertSame($customer->id, $consultation->user_id);
        Storage::disk('local')->assertExists($consultation->attachment);
        $attachment = route('consultations.attachment', $consultation);
        $this->get($attachment)->assertOk();

        $this->actingAs(User::factory()->create())->get($attachment)->assertForbidden();
        $this->get(route('consultations.show', $consultation))->assertForbidden();
        $this->get(route('consultations.index'))->assertOk()->assertDontSee('Yêu cầu mẫu');

        foreach (User::whereIn('role', ['staff', 'admin', 'user'])->get() as $account) {
            $this->actingAs($account)->patch(route('pharmacist.consultations.respond', $consultation), ['response' => 'Trái quyền'])->assertForbidden();
        }
        $this->actingAs(User::where('role', 'admin')->firstOrFail())->get($attachment)->assertForbidden();
        $this->actingAs($pharmacist)->get(route('pharmacist.consultations.index'))->assertOk()->assertSee('Yêu cầu mẫu');
        $this->get(route('pharmacist.consultations.show', $consultation))->assertOk();
        $this->get($attachment)->assertOk();
        $this->patch(route('pharmacist.consultations.respond', $consultation), ['response' => 'Phản hồi kiểm thử'])->assertRedirect();
        $this->patch(route('pharmacist.consultations.respond', $consultation), ['response' => 'Ghi đè'])->assertSessionHasErrors('response');
        $this->assertSame($pharmacist->id, $consultation->fresh()->reviewed_by);
        $this->actingAs($customer)->get(route('consultations.show', $consultation))->assertOk()->assertSee('Phản hồi kiểm thử')->assertDontSee('Ghi đè');
    }

    public function test_open_consultations_can_be_reclaimed_after_release_or_role_change(): void
    {
        $this->seed(DemoAccountSeeder::class);
        $customer = User::where('role', 'user')->firstOrFail();
        $admin = User::where('role', 'admin')->firstOrFail();
        $first = User::where('role', 'pharmacist')->firstOrFail();
        $second = User::factory()->create(['role' => 'pharmacist']);
        $this->startWorkShift($first, $second);
        $case = Consultation::create(['user_id' => $customer->id, 'subject' => 'Ca cần bàn giao', 'message' => 'Nội dung']);
        $claim = route('pharmacist.consultations.claim', $case);
        $release = route('pharmacist.consultations.release', $case);

        $this->actingAs($first)->post($claim)->assertSessionHasNoErrors();
        $this->get(route('pharmacist.consultations.index', ['mine' => 1]))->assertOk()->assertSee($case->subject);
        $this->actingAs($second)->get(route('pharmacist.consultations.index', ['mine' => 1]))->assertOk()->assertDontSee($case->subject);
        $this->post($release, ['handoff_reason' => 'Không phụ trách'])->assertSessionHasErrors('status');
        $this->actingAs($first)->post($release)->assertSessionHasErrors('handoff_reason');
        $this->post($release, ['handoff_reason' => 'Hết ca trực'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('consultation_assignments', [
            'consultation_id' => $case->id, 'actor_id' => $first->id, 'action' => 'released', 'reason' => 'Hết ca trực',
        ]);
        $this->assertSame('pending', $case->fresh()->workflow_status);
        $this->post($claim)->assertSessionHasNoErrors();
        $this->post(route('pharmacist.consultations.request-info', $case), ['body' => 'Xin bổ sung'])->assertSessionHasNoErrors();

        $this->actingAs($admin)->patch(route('admin.accounts.update', $first), ['role' => 'staff'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('consultation_assignments', [
            'consultation_id' => $case->id, 'actor_id' => $admin->id, 'pharmacist_id' => $first->id, 'action' => 'role_changed',
        ]);
        $this->assertNull($case->fresh()->assigned_to);
        $this->assertSame('information_needed', $case->fresh()->workflow_status);
        $this->actingAs($customer)->post(route('consultations.supplement', $case), ['body' => 'Đã bổ sung'])->assertSessionHasNoErrors();
        $this->assertSame('pending', $case->fresh()->workflow_status);
        $this->actingAs($second)->post($claim)->assertSessionHasNoErrors();
        $this->patch(route('pharmacist.consultations.respond', $case), ['response' => 'Phản hồi'])->assertSessionHasNoErrors();
        $this->assertSame($second->id, $case->fresh()->reviewed_by);
        $this->get(route('pharmacist.consultations.show', $case))->assertOk()->assertSee('Hết ca trực')->assertSee('Trả ca do đổi vai trò');
        $this->actingAs($customer)->get(route('consultations.show', $case))->assertOk()->assertDontSee('Hết ca trực');
    }

    public function test_summary_is_only_available_to_assigned_pharmacist_with_a_local_model(): void
    {
        Http::preventStrayRequests();
        Http::fake(['http://127.0.0.1:11434/api/generate' => Http::response(['response' => 'Bản tóm tắt thử'], 200)]);
        $customer = User::factory()->create();
        $assigned = User::factory()->create(['role' => 'pharmacist']);
        $other = User::factory()->create(['role' => 'pharmacist']);
        $this->startWorkShift($assigned, $other);
        $case = Consultation::create(['user_id' => $customer->id, 'subject' => 'Ca thử', 'message' => 'Nội dung demo', 'attachment' => 'prescriptions/private.pdf']);
        $case->forceFill(['assigned_to' => $assigned->id, 'workflow_status' => 'processing'])->save();
        $route = route('pharmacist.consultations.summarize', $case);

        config(['services.ollama.consultation_model' => null]);
        $this->actingAs($assigned)->get(route('pharmacist.consultations.show', $case))->assertOk()->assertDontSee('Tạo bản tóm tắt');
        $this->post($route)->assertNotFound();
        config(['services.ollama.consultation_model' => 'local-test']);
        $this->actingAs($other)->post($route)->assertForbidden();
        $this->actingAs($customer)->post($route)->assertForbidden();
        Http::assertNothingSent();

        $this->actingAs($assigned)->post($route)->assertOk()->assertSee('Bản tóm tắt thử');
        Http::assertSent(fn ($request) => $request['model'] === 'local-test'
            && str_contains($request['prompt'], 'Nội dung demo')
            && ! str_contains($request['prompt'], 'private.pdf'));
        $this->assertNull($case->fresh()->response);
        $this->actingAs($customer)->get(route('consultations.show', $case))->assertOk()->assertDontSee('Bản tóm tắt thử');
    }
}
