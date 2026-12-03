<div {{ $attributes->class('flex flex-wrap items-center gap-2') }}>
    @foreach(\App\Modules\Attendance\Enums\AttendanceStatus::cases() as $status)
        <x-attendance.mark :status="$status" />
    @endforeach
</div>
