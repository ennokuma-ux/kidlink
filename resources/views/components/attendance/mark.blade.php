@props(['status'])

@php
    $variant = match ($status) {
        \App\Modules\Attendance\Enums\AttendanceStatus::Present => 'success',
        \App\Modules\Attendance\Enums\AttendanceStatus::Late => 'warning',
        \App\Modules\Attendance\Enums\AttendanceStatus::Absent => 'danger',
        \App\Modules\Attendance\Enums\AttendanceStatus::Excused => 'info',
    };
@endphp

<x-ui.badge :variant="$variant" class="gap-1.5">
    <x-icon :name="$status->icon()" />
    {{ $status->label() }}
</x-ui.badge>
