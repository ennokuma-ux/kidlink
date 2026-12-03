@extends('layouts.admin')

@section('title', __('attendance.monthly_report'))
@section('page-title', __('attendance.reports_title'))

@include('attendance.admin.print')

@section('content')
<div class="attendance-report mx-auto max-w-6xl space-y-5">
    @include('attendance.admin.report-navigation')
    <x-ui.card data-no-print class="space-y-4">
            <x-attendance.section-picker :sections="$sections" :current="$section" target="admin.attendance.reports.monthly"
                :filters="['month' => $month->format('Y-m')]" :show-year="true" :show-unplaced="true" />
            <form method="GET" action="{{ route('admin.attendance.reports.monthly') }}" class="flex flex-wrap items-end gap-3">
                <input type="hidden" name="section" value="{{ $selection }}">
                <x-ui.field type="month" name="month" :label="__('attendance.month')" :value="$month->format('Y-m')" />
                <x-ui.button type="submit" variant="secondary">{{ __('attendance.filter') }}</x-ui.button>
                @if($children->isNotEmpty())
                    <x-ui.button onclick="window.print()">{{ __('attendance.print') }}</x-ui.button>
                @endif
            </form>
        </x-ui.card>
        <x-ui.card class="space-y-5">
            @include('attendance.admin.report-heading', ['heading' => __('attendance.monthly_report'), 'period' => $month->translatedFormat('F Y')])
            @if($totals->recorded)
                <dl class="flex flex-wrap justify-center gap-5">
                    @foreach(\App\Modules\Attendance\Enums\AttendanceStatus::cases() as $status)
                        <div class="text-center">
                            <dt class="text-sm font-semibold"><x-attendance.mark :status="$status" /></dt>
                            <dd class="text-xl font-bold">{{ $totals->{strtolower($status->value)} }}</dd>
                        </div>
                    @endforeach
                    <div class="text-center">
                        <dt class="text-sm font-semibold">{{ __('attendance.recorded') }}</dt>
                        <dd class="text-xl font-bold">{{ $totals->recorded }}</dd>
                    </div>
                    @isset($rate)
                        <div class="text-center">
                            <dt class="text-sm font-semibold">{{ __('expert.attendance_rate') }}</dt>
                            <dd class="text-xl font-bold">{{ $rate }}%</dd>
                        </div>
                    @endisset
                </dl>
            @endif
            @php($statuses = \App\Modules\Attendance\Enums\AttendanceStatus::cases())
            <x-ui.table :columns="[__('attendance.child'), ...array_map(fn ($status) => $status->label(), $statuses), __('attendance.recorded'), ...(isset($rate) ? [__('expert.attendance_rate')] : [])]"
                :caption="__('attendance.monthly_report')" :is-empty="$children->isEmpty()">
                <x-slot:empty><x-ui.empty-state :message="__('attendance.empty_report')" /></x-slot:empty>
                @foreach($children as $child)
                    <tr>
                        <x-ui.table-cell :label="__('attendance.child')">{{ $child->full_name ?? ($child->first_name.' '.$child->last_name) }}</x-ui.table-cell>
                        @foreach($statuses as $status)
                            <x-ui.table-cell :label="$status->label()"><x-attendance.mark :status="$status" /> {{ $child->{strtolower($status->value)} }}</x-ui.table-cell>
                        @endforeach
                        <x-ui.table-cell :label="__('attendance.recorded')">{{ $child->recorded }}</x-ui.table-cell>
                        @isset($child->rate)
                            <x-ui.table-cell :label="__('expert.attendance_rate')">{{ $child->rate }}%</x-ui.table-cell>
                        @endisset
                    </tr>
                @endforeach
            </x-ui.table>
            @if($children->isNotEmpty())
                @include('attendance.admin.report-signatures', ['worker' => $section?->teacher])
            @endif
            @if($children->hasPages())
                <p class="hidden text-center text-sm print:block">{{ __('school_year.pagination.position', ['page' => $children->currentPage(), 'last' => $children->lastPage()]) }}</p>
            @endif
        </x-ui.card>
        <div data-no-print><x-school-year.pagination :paginator="$children" /></div>
</div>
@endsection
