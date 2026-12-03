@extends('layouts.parent')

@section('title', __('parent_ui.attendance_title'))
@section('page-title', __('parent_ui.attendance_title'))

@section('content')
@if(!$child)
<div class="bg-[#fff9e6] border-l-4 border-[#ffd04a] p-6 rounded-lg mb-6">
    <p class="text-[#8a6500]">{{ __('parent_ui.no_child_selected') }}</p>
</div>
@else
@include('components.child_selector', ['children' => $children, 'child' => $child])

<div class="mb-6">
    <h2 class="text-xl font-bold text-gray-800">{{ __('parent_ui.child_attendance', ['name' => $child->first_name]) }}</h2>
    <p class="text-gray-500 text-sm">{{ $month->translatedFormat('F Y') }}</p>
</div>

@php
    $statuses = \App\Modules\Attendance\Enums\AttendanceStatus::cases();
    $counts = compact('present', 'late', 'absent', 'excused');
@endphp
<div class="mb-3 grid grid-cols-2 gap-4 lg:grid-cols-5">
    @foreach($statuses as $status)
        <div class="rounded-xl border border-kl-border/40 bg-kl-surface p-3 sm:p-4">
            <x-attendance.mark :status="$status" />
            <p class="mt-1 text-2xl font-bold text-kl-ink">{{ $counts[strtolower($status->value)] }}</p>
        </div>
    @endforeach
    <div class="rounded-xl border border-kl-border/40 bg-kl-surface p-3 sm:p-4 col-span-2 lg:col-span-1">
        <p class="text-gray-500 text-xs font-semibold uppercase">{{ __('expert.attendance_rate') }}</p>
        <p class="text-2xl font-bold text-kl-ink mt-1">{{ $total > 0 ? $rate.'%' : __('attendance.unavailable') }}</p>
    </div>
</div>
<p class="text-xs text-gray-500 mb-8">{{ __('parent_ui.rate_note') }}</p>

<!-- Month Navigation (keeps the selected child) -->
<div class="mb-6 flex flex-wrap items-center gap-3" data-ajax-filter-scope>
    <a href="{{ route('parent.attendance.index', ['child_id' => $child->id, 'month' => $month->copy()->subMonthNoOverflow()->format('Y-m')]) }}" class="px-3 py-1.5 bg-white border border-gray-200 rounded-lg text-sm font-semibold hover:border-orange-300 transition">{{ __('parent_ui.prev_month') }}</a>
    <span class="text-sm font-bold text-gray-700">{{ $month->translatedFormat('F Y') }}</span>
    @if($canGoNext)
    <a href="{{ route('parent.attendance.index', ['child_id' => $child->id, 'month' => $month->copy()->addMonthNoOverflow()->format('Y-m')]) }}" class="px-3 py-1.5 bg-white border border-gray-200 rounded-lg text-sm font-semibold hover:border-orange-300 transition">{{ __('parent_ui.next_month') }}</a>
    @else
    <span class="px-3 py-1.5 bg-gray-50 border border-gray-100 rounded-lg text-sm font-semibold text-gray-300 cursor-not-allowed">{{ __('parent_ui.next_month') }}</span>
    @endif
</div>

@php
    // Describes the chosen date, published status and correction marker.
    $dayInfo = function (array $day): array {
        $status = \App\Modules\Attendance\Enums\AttendanceStatus::tryFrom($day['status'] ?? '');
        $note = $day['weekend'] ? __('attendance.weekend') : ($day['future'] ? __('attendance.upcoming') : __('parent_ui.legend_no_record'));

        return [
            'date' => $day['date'],
            'label' => \Carbon\Carbon::parse($day['date'])->translatedFormat('l, F j, Y'),
            'status' => $status?->value,
            'text' => $status?->label() ?? $note,
            'corrected' => $day['corrected'],
        ];
    };
    $today = \Carbon\Carbon::today()->format('Y-m-d');
    $todayDay = collect($monthlyChart)->firstWhere('date', $today);
@endphp
<div class="mb-8 rounded-xl border border-kl-border/40 bg-kl-surface p-3 sm:p-6" x-data="{ picked: @js($todayDay ? $dayInfo($todayDay) : null) }">
    @if($total === 0)
    <p class="text-sm text-gray-500 mb-4">{{ __('parent_ui.no_attendance_month') }}</p>
    @endif
    <div class="grid grid-cols-7 gap-1 sm:gap-2">
        @foreach([__('parent_ui.day_sun'), __('parent_ui.day_mon'), __('parent_ui.day_tue'), __('parent_ui.day_wed'), __('parent_ui.day_thu'), __('parent_ui.day_fri'), __('parent_ui.day_sat')] as $dayName)
        <div class="text-center text-xs font-bold text-gray-500 pb-2">{{ $dayName }}</div>
        @endforeach
        @for($i = 0; $i < $month->copy()->startOfMonth()->dayOfWeek; $i++)
        <div></div>
        @endfor
        @foreach($monthlyChart as $day)
        @php
        $status = \App\Modules\Attendance\Enums\AttendanceStatus::tryFrom($day['status'] ?? '');
        $bg = $status?->appearance() ?? 'bg-kl-surface-muted text-kl-ink-muted';
        $info = $dayInfo($day);
        @endphp
        <button type="button" @click="picked = @js($info)" :aria-pressed="picked && picked.date === '{{ $day['date'] }}' ? 'true' : 'false'" :class="{ 'ring-2 ring-kl-focus': picked && picked.date === '{{ $day['date'] }}' }" class="kl-focus flex min-w-0 flex-col items-center justify-center gap-1 rounded-lg p-1 text-sm font-semibold {{ $bg }}"
            aria-label="{{ $info['label'] }}, {{ $info['text'] }}{{ $day['corrected'] ? ', '.__('attendance.corrected') : '' }}"
            title="{{ $info['label'] }}, {{ $info['text'] }}">
            {{ $day['day'] }}
            @if($status)<x-icon :name="$status->icon()" class="size-3" />@endif
            @if($day['corrected'])
                <span aria-hidden="true" class="inline-block size-1.5 rounded-full bg-current align-super"></span>
            @endif
        </button>
        @endforeach
    </div>

    <div class="mt-5 min-h-[3.5rem] rounded-xl border border-gray-100 bg-gray-50 px-4 py-3 flex flex-wrap items-center justify-between gap-2" aria-live="polite">
        <p x-show="!picked" class="text-sm text-gray-500">{{ __('attendance.calendar_hint') }}</p>
        <template x-if="picked">
            <p class="text-sm font-semibold text-gray-700" x-text="picked.label"></p>
        </template>
        @foreach($statuses as $status)
            <span x-cloak x-show="picked && picked.status === @js($status->value)"><x-attendance.mark :status="$status" /></span>
        @endforeach
        <span x-show="picked && !picked.status" style="display:none" class="px-3 py-1 rounded-full text-xs font-bold bg-gray-200 text-gray-500" x-text="picked && picked.text"></span>
        <span x-show="picked && picked.corrected" style="display:none"><x-ui.badge variant="info">{{ __('attendance.corrected') }}</x-ui.badge></span>
    </div>

    <div class="flex flex-wrap gap-x-4 gap-y-2 mt-5 text-xs text-gray-500">
        @foreach($statuses as $status)
            <x-attendance.mark :status="$status" />
        @endforeach
        <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded bg-gray-50 border border-gray-200"></span>{{ __('parent_ui.legend_no_record') }}</span>
    </div>
</div>

<!-- Monthly Summary -->
@if(count($monthlySummary) > 0)
<div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100">
    <h3 class="text-lg font-bold text-gray-800 mb-4">{{ __('parent_ui.monthly_summary') }}</h3>
    @foreach($monthlySummary as $m)
    <div class="flex items-center gap-4 p-3 {{ $loop->last ? '' : 'border-b border-gray-50' }}">
        <div class="w-24">
            <p class="text-sm font-semibold text-gray-700">{{ $m['month'] }}</p>
        </div>
        <div class="flex-1">
            <div class="w-full bg-gray-100 rounded-full h-2">
                <div class="h-2 rounded-full bg-kl-success" style="width: {{ $m['recorded'] > 0 ? $m['rate'] : 0 }}%"></div>
            </div>
            <div class="mt-1 text-xs text-kl-ink-muted">
                @if($m['recorded'] > 0)
                    <span class="flex flex-wrap gap-2">
                        @foreach($statuses as $status)
                            <span class="inline-flex items-center gap-1">
                                <x-attendance.mark :status="$status" />{{ $m[strtolower($status->value)] }}
                            </span>
                        @endforeach
                    </span>
                @else
                    {{ __('parent_ui.no_attendance_month') }}
                @endif
            </div>
        </div>
        <div class="text-right">
            <span class="text-sm font-bold text-gray-600">{{ $m['recorded'] > 0 ? $m['rate'].'%' : __('attendance.unavailable') }}</span>
        </div>
    </div>
    @endforeach
</div>
@endif

@endif
@endsection
