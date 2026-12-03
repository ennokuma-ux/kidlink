@php
    $attendanceStatuses = [];
    foreach (\App\Modules\Attendance\Enums\AttendanceStatus::cases() as $status) {
        $attendanceStatuses[strtolower($status->value)] = ['label' => $status->label(), 'token' => $status->colorToken()];
    }
@endphp
const attendanceStatuses = @json($attendanceStatuses);
const attendanceTheme = getComputedStyle(document.documentElement);
// Resolves a KidLink theme color to a value the chart canvas can draw.
const attendanceColor = token => 'rgb(' + attendanceTheme.getPropertyValue('--kl-' + token).trim() + ')';
