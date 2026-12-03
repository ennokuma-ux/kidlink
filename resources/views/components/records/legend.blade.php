@props(['standardBands'])

<div class="mb-5 flex flex-wrap gap-4">
    <div class="space-y-2">
        <h3 class="text-sm font-semibold">{{ __('records.attendance') }}</h3>
        <div class="flex flex-wrap gap-2">
            @foreach(\App\Modules\Attendance\Enums\AttendanceStatus::cases() as $status)
                <x-attendance.mark :status="$status" />
            @endforeach
        </div>
    </div>
    <div class="space-y-2">
        <h3 class="text-sm font-semibold">{{ __('records.bands') }}</h3>
        <div class="flex flex-wrap gap-2">
            @foreach(array_keys($standardBands) as $band)
                <x-records.label :token="\App\Support\RecordColors::token('band', $band)">{{ $band }}</x-records.label>
            @endforeach
        </div>
    </div>
    <div class="space-y-2">
        <h3 class="text-sm font-semibold">{{ __('records.severities') }}</h3>
        <div class="flex flex-wrap gap-2">
            @foreach(\App\Modules\Expert\Enums\Severity::cases() as $severity)
                <x-records.label :token="\App\Support\RecordColors::token('severity', $severity->value)">{{ __('expert.severity.'.$severity->value) }}</x-records.label>
            @endforeach
        </div>
    </div>
</div>
