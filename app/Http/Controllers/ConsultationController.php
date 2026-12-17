<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Consultation;
use App\Models\ConsultationMessage;
use App\Models\User;
use App\Services\ConsultationSummary;
use App\Services\WebNotifications;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class ConsultationController extends Controller
{
    private const ATTACHMENT_RULES = ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:3072'];

    public function __construct(private WebNotifications $notifications) {}

    public function index(Request $request)
    {
        $pharmacist = $request->user()->role === Role::Pharmacist->value;
        $status = $request->string('status')->toString();
        $mine = $pharmacist && $request->boolean('mine');
        $consultations = Consultation::query()
            ->when($pharmacist, fn ($query) => $query->with('customer', 'assignee'), fn ($query) => $query->where('user_id', $request->user()->id))
            ->when($mine, fn ($query) => $query->where('assigned_to', $request->user()->id))
            ->when(in_array($status, ['pending', 'processing', 'information_needed', 'answered'], true), fn ($query) => $query->where('workflow_status', $status))
            ->latest('id')->paginate(12)->withQueryString();

        return response()->view('consultations.index', compact('pharmacist', 'status', 'consultations', 'mine'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'subject' => ['required', 'string', 'max:150'],
            'message' => ['required', 'string', 'max:5000'],
            'attachment' => self::ATTACHMENT_RULES,
        ]);
        $data['attachment'] = $this->storeAttachment($request);

        try {
            $consultation = DB::transaction(function () use ($data, $request) {
                $item = Consultation::create($data + ['user_id' => $request->user()->id]);
                $this->notifications->send($this->notifications->forRole(Role::Pharmacist), 'Yêu cầu tư vấn mới',
                    'Yêu cầu #'.$item->id.' đang chờ dược sĩ tiếp nhận.', route('pharmacist.consultations.show', $item, false));

                return $item;
            }, 3);
        } catch (Throwable $exception) {
            if (isset($data['attachment'])) {
                Storage::disk('local')->delete($data['attachment']);
            }
            throw $exception;
        }

        return redirect()->route('consultations.show', $consultation)->with('success', 'Đã gửi yêu cầu tư vấn.');
    }

    public function show(Request $request, Consultation $consultation)
    {
        Gate::authorize('view', $consultation);
        return $this->showCase($request, $consultation);
    }

    public function summarize(Request $request, Consultation $consultation, ConsultationSummary $summaries)
    {
        Gate::authorize('respond', $consultation);
        abort_unless($consultation->assigned_to === $request->user()->id, 403);
        abort_unless($summaries->enabled(), 404);
        $summary = $summaries->generate($consultation);
        abort_unless($consultation->fresh()?->assigned_to === $request->user()->id
            && $request->user()->fresh()?->role === Role::Pharmacist->value, 403);

        return $this->showCase($request, $consultation, $summary,
            $summary === null ? 'Không lấy được bản tóm tắt. Bạn có thể tiếp tục xem nội dung trao đổi.' : null);
    }

    private function showCase(Request $request, Consultation $consultation, ?string $summary = null, ?string $summaryError = null)
    {
        $pharmacist = $request->user()->role === Role::Pharmacist->value;
        $consultation->load('customer', 'reviewer', 'assignee', 'messages');
        if ($pharmacist) {
            $consultation->load(['assignments' => fn ($query) => $query->with('actor', 'pharmacist')->latest('id')]);
        }
        $mime = $consultation->attachment && Storage::disk('local')->exists($consultation->attachment)
            ? Storage::disk('local')->mimeType($consultation->attachment) : null;

        return response()->view('consultations.show', [
            'consultation' => $consultation,
            'pharmacist' => $pharmacist,
            'canSummarize' => $pharmacist && $consultation->assigned_to === $request->user()->id
                && app(ConsultationSummary::class)->enabled(),
            'summary' => $summary,
            'summaryError' => $summaryError,
            'mime' => $mime,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function download(Consultation $consultation)
    {
        Gate::authorize('view', $consultation);
        return $this->downloadAttachment($consultation->attachment);
    }

    public function downloadSupplement(Consultation $consultation, ConsultationMessage $message)
    {
        Gate::authorize('view', $consultation);
        abort_unless($message->kind === 'supplement', 404);

        return $this->downloadAttachment($message->attachment);
    }

    private function downloadAttachment(?string $path)
    {
        $disk = Storage::disk('local');
        abort_unless($path && $disk->exists($path), 404);

        return $disk->download($path, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function respond(Request $request, Consultation $consultation)
    {
        Gate::authorize('respond', $consultation);
        $data = $request->validate([
            'response' => ['required', 'string', 'max:5000'],
            'intent' => ['sometimes', 'required', 'in:request_information,complete'],
        ], ['intent.required' => 'Vui lòng chọn loại phản hồi.']);

        if (($data['intent'] ?? 'complete') === 'request_information') {
            $this->exchange($consultation, $request->user()->id, $data['response'], true);

            return back()->with('success', 'Đã yêu cầu bổ sung thông tin.');
        }

        DB::transaction(function () use ($consultation, $request, $data) {
            $this->lockPharmacist($request->user()->id);
            $wasUnassigned = Consultation::lockForUpdate()->findOrFail($consultation->id)->assigned_to === null;
            $updated = Consultation::whereKey($consultation->id)->whereIn('workflow_status', ['pending', 'processing'])
                ->where(fn ($query) => $query->whereNull('assigned_to')->orWhere('assigned_to', $request->user()->id))->update([
                    'response' => $data['response'],
                    'reviewed_by' => $request->user()->id,
                    'reviewed_at' => now(),
                    'assigned_to' => $request->user()->id,
                    'workflow_status' => 'answered',
                ]);
            if (! $updated) {
                throw ValidationException::withMessages(['response' => 'Yêu cầu đã được dược sĩ phản hồi.']);
            }
            if ($wasUnassigned) {
                $actor = $request->user()->id;
                $consultation->assignments()->create(['actor_id' => $actor, 'pharmacist_id' => $actor, 'action' => 'claimed']);
            }
            $this->notifyCustomer($consultation, 'Dược sĩ đã phản hồi', 'Mở yêu cầu tư vấn để xem phản hồi.');
        }, 3);

        return back()->with('success', 'Đã gửi phản hồi cho khách hàng.');
    }

    public function preview(Consultation $consultation)
    {
        Gate::authorize('view', $consultation);
        $disk = Storage::disk('local');
        abort_unless($consultation->attachment && $disk->exists($consultation->attachment), 404);
        $mime = $disk->mimeType($consultation->attachment);
        abort_unless(in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'], true), 404);

        return $disk->response($consultation->attachment, null, [
            'Content-Type' => $mime, 'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff', 'X-Frame-Options' => 'SAMEORIGIN',
        ]);
    }

    public function claim(Request $request, Consultation $consultation)
    {
        Gate::authorize('respond', $consultation);
        DB::transaction(function () use ($consultation, $request) {
            $actor = $request->user()->id;
            $this->lockPharmacist($actor);
            $item = Consultation::lockForUpdate()->findOrFail($consultation->id);
            if ($item->assigned_to !== null || ! in_array($item->workflow_status, ['pending', 'information_needed'], true)) {
                throw ValidationException::withMessages(['status' => 'Yêu cầu đã được tiếp nhận.']);
            }
            $item->forceFill([
                'assigned_to' => $actor,
                'workflow_status' => $item->workflow_status === 'pending' ? 'processing' : 'information_needed',
            ])->save();
            $item->assignments()->create(['actor_id' => $actor, 'pharmacist_id' => $actor, 'action' => 'claimed']);
            if ($item->workflow_status === 'processing') {
                $this->notifyCustomer($item, 'Dược sĩ đã tiếp nhận', 'Yêu cầu tư vấn của bạn đang được xử lý.');
            }
        }, 3);

        return back()->with('success', 'Đã tiếp nhận yêu cầu.');
    }

    public function release(Request $request, Consultation $consultation)
    {
        Gate::authorize('respond', $consultation);
        $data = $request->validate(['handoff_reason' => ['required', 'string', 'max:500']]);
        DB::transaction(function () use ($consultation, $request, $data) {
            $actor = $request->user()->id;
            $this->lockPharmacist($actor);
            if (! Consultation::releaseAssignments($actor, $actor, $data['handoff_reason'], $consultation->id)) {
                throw ValidationException::withMessages(['status' => 'Chỉ dược sĩ đang phụ trách mới có thể trả ca về hàng chờ.']);
            }

            $this->notifications->send($this->notifications->forRole(Role::Pharmacist), 'Có ca tư vấn cần tiếp nhận',
                'Yêu cầu #'.$consultation->id.' đã về hàng chờ.', route('pharmacist.consultations.show', $consultation, false));
        }, 3);

        return back()->with('success', 'Đã trả ca về hàng chờ.');
    }

    private function lockPharmacist(int $actor): void
    {
        abort_unless(User::lockForUpdate()->findOrFail($actor)->role === Role::Pharmacist->value, 403);
    }

    public function requestInformation(Request $request, Consultation $consultation)
    {
        Gate::authorize('respond', $consultation);
        $data = $request->validate(['body' => ['required', 'string', 'max:5000']]);
        $this->exchange($consultation, $request->user()->id, $data['body'], true);

        return back()->with('success', 'Đã yêu cầu bổ sung thông tin.');
    }

    public function supplement(Request $request, Consultation $consultation)
    {
        Gate::authorize('view', $consultation);
        $data = $request->validate([
            'body' => ['required_without:attachment', 'nullable', 'string', 'max:5000'],
            'attachment' => self::ATTACHMENT_RULES,
        ]);
        $attachment = $this->storeAttachment($request);

        try {
            $this->exchange($consultation, $request->user()->id, $data['body'] ?? '', false, $attachment);
        } catch (Throwable $exception) {
            if ($attachment !== null) {
                Storage::disk('local')->delete($attachment);
            }
            throw $exception;
        }

        return back()->with('success', 'Đã gửi thông tin bổ sung.');
    }

    private function storeAttachment(Request $request): ?string
    {
        $path = $request->file('attachment')?->store('prescriptions', 'local');
        abort_if($path === false, 500, 'Không thể lưu tệp đơn thuốc.');

        return $path;
    }

    private function exchange(Consultation $consultation, int $actor, string $body, bool $fromPharmacist, ?string $attachment = null): void
    {
        DB::transaction(function () use ($consultation, $actor, $body, $fromPharmacist, $attachment) {
            if ($fromPharmacist) {
                $this->lockPharmacist($actor);
            }
            $item = Consultation::lockForUpdate()->findOrFail($consultation->id);
            $valid = $fromPharmacist
                ? $item->canRequestInformation($actor)
                : $item->workflow_status === 'information_needed' && $item->user_id === $actor;
            if (! $valid) {
                throw ValidationException::withMessages(['body' => 'Trạng thái yêu cầu đã thay đổi.']);
            }
            if ($fromPharmacist && $item->workflow_status === 'answered') {
                if ($item->response !== null) {
                    $previous = $item->messages()->make([
                        'user_id' => $actor,
                        'body' => $item->response,
                        'kind' => 'reply',
                    ]);
                    $previous->created_at = $item->reviewed_at ?? now();
                    $previous->save();
                }
                $item->forceFill(['response' => null, 'reviewed_by' => null, 'reviewed_at' => null]);
            }
            $item->messages()->create([
                'user_id' => $actor,
                'body' => $body,
                'kind' => $fromPharmacist ? 'request' : 'supplement',
                'attachment' => $attachment,
            ]);
            $status = $fromPharmacist ? 'information_needed' : ($item->assigned_to ? 'processing' : 'pending');
            $item->forceFill(['workflow_status' => $status])->save();
            if ($fromPharmacist) {
                $this->notifyCustomer($item, 'Dược sĩ yêu cầu bổ sung', 'Mở yêu cầu tư vấn để gửi thêm thông tin hoặc tệp.');
            } else {
                $this->notifications->send($this->notifications->forRole(Role::Pharmacist, $item->assigned_to),
                    'Khách đã bổ sung tư vấn', 'Yêu cầu #'.$item->id.' có thông tin mới.',
                    route('pharmacist.consultations.show', $item, false));
            }
        }, 3);
    }

    private function notifyCustomer(Consultation $consultation, string $title, string $body): void
    {
        $this->notifications->send($this->notifications->forRole(Role::User, $consultation->user_id),
            $title, $body, route('consultations.show', $consultation, false));
    }
}
