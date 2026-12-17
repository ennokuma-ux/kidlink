@extends('layouts.parent')

@section('title', __('parent_ui.attendance_title'))
@section('page-title', __('parent_ui.attendance_title'))
@section('page-subtitle', $child->name.' · '.$month->translatedFormat('F Y'))

@section('content')
<div class="space-y-6">
    <x-parent.child-switcher :children="$children" :child="$child" :search="$childSearch" />
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        <x-ui.stat :title="__('parent_ui.present_days')" :subtitle="$month->translatedFormat('F Y')" :value="__('common.of_total', ['count' => $present + $late, 'total' => $total])"
            icon="calendar" variant="success" mono>
            @if($total > 0)
                <x-slot:badge>{{ $rate }}%</x-slot:badge>
            @endif
        </x-ui.stat>
        <x-ui.stat :title="__('parent_ui.excused_absences')" :value="$excused" icon="clipboard" variant="warning" mono />
        <x-ui.stat :title="__('dashboard.absences')" :value="$absent" icon="close-circle" variant="danger" mono />
    </div>
    <x-ui.card :title="__('parent_ui.daily_attendance')" :subtitle="$month->translatedFormat('F Y')">
        <x-slot:actions>
            <div class="flex flex-wrap gap-2">
                <x-ui.button variant="secondary" size="sm"
                    :href="route('parent.attendance.index', ['child_id' => $child->id, 'month' => $month->subMonth()->format('Y-m')])">{{ __('parent_ui.prev_month') }}</x-ui.button>
                <x-ui.button variant="secondary" size="sm" :disabled="!$canGoNext"
                    :href="route('parent.attendance.index', ['child_id' => $child->id, 'month' => $month->addMonth()->format('Y-m')])">{{ __('parent_ui.next_month') }}</x-ui.button>
            </div>
        </x-slot:actions>
        @include('parent.partials.attendance-table', ['records' => $attendances, 'caption' => __('parent_ui.daily_attendance'), 'emptyMessage' => __('parent_ui.no_attendance_month')])
        <p class="mt-3 text-sm text-kl-ink-muted">{{ __('parent_ui.rate_note') }}</p>
    </x-ui.card>
    <x-ui.card :title="__('parent_ui.monthly_summary')">
        <ul class="divide-y divide-kl-border-soft">
            @foreach($monthlySummary as $summary)
                <li class="space-y-2 py-3">
                    <x-ui.progress :label="$summary['month']" :value="$summary['rate']" :value-label="$summary['recorded'] > 0 ? $summary['rate'].'%' : __('attendance.unavailable')" />
                    @if($summary['recorded'] > 0)
                        <div class="flex flex-wrap gap-2">
                            @foreach(\App\Modules\Attendance\Enums\AttendanceStatus::cases() as $status)
                                <x-attendance.mark :status="$status" :count="$summary[strtolower($status->value)]" />
                            @endforeach
                        </div>
                    @else
                        <p class="text-sm text-kl-ink-muted">{{ __('parent_ui.no_attendance_month') }}</p>
                    @endif
                </li>
            @endforeach
        </ul>
    </x-ui.card>
</div>
@endsection
