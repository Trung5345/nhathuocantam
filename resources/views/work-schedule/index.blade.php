@extends('layout')
@section('title', 'Lịch làm việc · An Tâm')
@section('content')
@php
    $scheduleRoute = auth()->user()->role.'.schedule.index';
@endphp
<div class="workspace-title">
    <div>
        <h1>{{ $admin ? 'Lịch làm việc' : 'Lịch làm việc của tôi' }}</h1>
        <p>{{ $week->format('d/m/Y') }} – {{ $nextWeek->subDay()->format('d/m/Y') }} · Giờ Việt Nam</p>
    </div>
    @if ($admin)
        <a class="btn btn-shop" href="{{ route('admin.schedule.create', ['week' => $week->toDateString()]) }}">
            <i class="bi bi-calendar-plus" aria-hidden="true"></i> Phân ca
        </a>
    @endif
</div>

<div class="d-flex flex-wrap justify-content-between gap-3 mb-3">
    <nav class="d-flex flex-wrap gap-2" aria-label="Chuyển tuần làm việc">
        <a class="btn btn-outline-shop" href="{{ route($scheduleRoute, ['week' => $week->subWeek()->toDateString()]) }}">Tuần trước</a>
        <a class="btn btn-outline-shop" href="{{ route($scheduleRoute) }}">Tuần này</a>
        <a class="btn btn-outline-shop" href="{{ route($scheduleRoute, ['week' => $nextWeek->toDateString()]) }}">Tuần sau</a>
    </nav>
    <form action="{{ route($scheduleRoute) }}" method="get" class="d-flex gap-2">
        <label class="visually-hidden" for="schedule-week">Chọn ngày trong tuần</label>
        <input class="form-control" id="schedule-week" type="date" name="week" value="{{ $week->toDateString() }}" required>
        <button class="btn btn-outline-shop text-nowrap" type="submit">Xem tuần</button>
    </form>
</div>

<div class="table-responsive table-panel" tabindex="0" role="region" aria-label="Lịch làm việc từ thứ Hai đến Chủ nhật">
    <table class="table work-week mb-0">
        <thead>
            <tr>
                @foreach ($days as $day)
                    <th scope="col">{{ $day['label'] }}<time datetime="{{ $day['date']->toDateString() }}">{{ $day['date']->format('d/m') }}</time></th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            <tr>
                @foreach ($days as $day)
                    <td>
                        @forelse ($day['shifts'] as $shift)
                            @php
                                $start = max($shift->starts_at, $day['date'])->timezone($shift::TIMEZONE);
                                $nextDay = $day['date']->addDay();
                                $end = min($shift->ends_at, $nextDay)->timezone($shift::TIMEZONE);
                            @endphp
                            <div class="work-week-shift">
                                <strong>
                                    <time datetime="{{ $start->toIso8601String() }}" title="{{ $start->format('d/m/Y H:i') }}">{{ $start->format('H:i') }}</time> –
                                    <time datetime="{{ $end->toIso8601String() }}" title="{{ $end->format('d/m/Y H:i') }}">{{ $end == $nextDay ? '24:00' : $end->format('H:i') }}</time>
                                </strong>
                                @if ($admin || $shift->note)
                                    <div class="work-week-shift-details">
                                        @if ($admin)
                                            <div class="fw-semibold">{{ $shift->assignee->name }}</div>
                                            <small class="d-block text-secondary">{{ $shift->assignee->roleLabel() }} · {{ $shift->assignee->email }}</small>
                                        @endif
                                        @if ($shift->note)<div class="mt-1">{{ $shift->note }}</div>@endif
                                    </div>
                                @endif
                                @if ($admin)
                                    <div class="work-week-shift-actions">
                                        @include('partials.record-actions', [
                                            'editUrl' => route('admin.schedule.edit', ['shift' => $shift, 'week' => $week->toDateString()]),
                                            'deleteUrl' => route('admin.schedule.destroy', ['shift' => $shift, 'week' => $week->toDateString()]),
                                            'recordName' => 'ca làm việc của '.$shift->assignee->name,
                                            'confirmation' => 'Xóa ca làm việc của '.$shift->assignee->name.'?',
                                        ])
                                    </div>
                                @endif
                            </div>
                        @empty
                            <span class="text-secondary small">Chưa có ca</span>
                        @endforelse
                    </td>
                @endforeach
            </tr>
        </tbody>
    </table>
</div>
@endsection
