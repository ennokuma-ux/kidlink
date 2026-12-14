<div class="flex flex-wrap gap-2">
    @foreach(\App\Modules\Attendance\Enums\AttendanceStatus::cases() as $mark)
        <x-attendance.mark :status="$mark" :count="$counts[$mark->value] ?? 0" :data-attendance-count="$mark->value" />
    @endforeach
</div>
