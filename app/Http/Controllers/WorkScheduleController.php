<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\User;
use App\Models\WorkShift;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class WorkScheduleController extends Controller
{
    private const ASSIGNABLE_ROLES = [Role::Staff->value, Role::Pharmacist->value];

    public function index(Request $request): View
    {
        $week = $this->selectedWeek($request);
        $nextWeek = $week->addWeek();
        $admin = $request->routeIs('admin.*');

        $shifts = WorkShift::with('assignee')
            ->overlapping($week->utc()->toDateTimeString(), $nextWeek->utc()->toDateTimeString())
            ->when(! $admin, fn ($query) => $query->where('user_id', $request->user()->id))
            ->orderBy('starts_at')->orderBy('id')->get();

        $days = [];
        foreach (['Thứ 2', 'Thứ 3', 'Thứ 4', 'Thứ 5', 'Thứ 6', 'Thứ 7', 'Chủ nhật'] as $offset => $label) {
            $date = $week->addDays($offset);
            $endOfDay = $date->addDay();
            $days[] = [
                'label' => $label,
                'date' => $date,
                'shifts' => $shifts->filter(fn (WorkShift $shift) => $shift->starts_at < $endOfDay && $shift->ends_at > $date),
            ];
        }

        return view('work-schedule.index', compact('week', 'nextWeek', 'admin', 'days'));
    }

    public function create(Request $request): View
    {
        return $this->form(new WorkShift, $this->selectedWeek($request));
    }

    public function edit(Request $request, WorkShift $shift): View
    {
        return $this->form($shift, $this->selectedWeek($request));
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->save($request, new WorkShift);
    }

    public function update(Request $request, WorkShift $shift): RedirectResponse
    {
        return $this->save($request, $shift);
    }

    public function destroy(Request $request, WorkShift $shift): RedirectResponse
    {
        $week = $this->selectedWeek($request);
        $shift->delete();

        return redirect()->route('admin.schedule.index', ['week' => $week->toDateString()])
            ->with('success', 'Đã xóa ca làm việc.');
    }

    private function form(WorkShift $shift, CarbonImmutable $week): View
    {
        $assignees = User::whereIn('role', self::ASSIGNABLE_ROLES)->orderBy('name')->orderBy('id')->get();

        return view('work-schedule.form', compact('shift', 'week', 'assignees'));
    }

    private function save(Request $request, WorkShift $shift): RedirectResponse
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer', 'min:1'],
            'starts_at' => ['required', 'date_format:Y-m-d\TH:i'],
            'ends_at' => ['required', 'date_format:Y-m-d\TH:i', 'after:starts_at'],
            'note' => ['nullable', 'string', 'max:300'],
        ], [
            'user_id.required' => 'Hãy chọn nhân viên hoặc dược sĩ.',
            'starts_at.required' => 'Hãy nhập thời gian bắt đầu.',
            'ends_at.required' => 'Hãy nhập thời gian kết thúc.',
            'ends_at.after' => 'Thời gian kết thúc phải sau thời gian bắt đầu.',
        ]);

        $start = CarbonImmutable::createFromFormat('!Y-m-d\TH:i', $data['starts_at'], WorkShift::TIMEZONE);
        $end = CarbonImmutable::createFromFormat('!Y-m-d\TH:i', $data['ends_at'], WorkShift::TIMEZONE);
        $data['starts_at'] = $start->utc()->toDateTimeString();
        $data['ends_at'] = $end->utc()->toDateTimeString();

        DB::transaction(function () use ($shift, $data) {
            $current = $shift->exists ? WorkShift::lockForUpdate()->findOrFail($shift->id) : new WorkShift;
            // Serialize assignments for the same person, including the first assignment.
            $assignee = User::lockForUpdate()->find($data['user_id']);
            if ($assignee === null || ! in_array($assignee->role, self::ASSIGNABLE_ROLES, true)) {
                throw ValidationException::withMessages(['user_id' => 'Hãy chọn tài khoản nhân viên hoặc dược sĩ.']);
            }

            $overlap = WorkShift::where('user_id', $assignee->id)->overlapping($data['starts_at'], $data['ends_at'])
                ->when($current->exists, fn ($query) => $query->whereKeyNot($current->id))->exists();
            if ($overlap) {
                throw ValidationException::withMessages(['starts_at' => 'Tài khoản này đã có ca làm việc trùng giờ.']);
            }

            $current->fill($data)->save();
        }, 3);

        return redirect()->route('admin.schedule.index', ['week' => $start->startOfWeek(CarbonImmutable::MONDAY)->toDateString()])
            ->with('success', 'Đã lưu ca làm việc.');
    }

    private function selectedWeek(Request $request): CarbonImmutable
    {
        $date = $request->validate(['week' => ['nullable', 'date_format:Y-m-d']])['week'] ?? null;

        return CarbonImmutable::parse($date, WorkShift::TIMEZONE)->startOfWeek(CarbonImmutable::MONDAY);
    }
}
