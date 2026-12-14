@php
    $attendanceStatuses = [];
    foreach (\App\Modules\Attendance\Enums\AttendanceStatus::cases() as $status) {
        $attendanceStatuses[strtolower($status->value)] = ['label' => $status->label(), 'token' => $status->colorToken()];
    }
@endphp
const attendanceStatuses = @json($attendanceStatuses);
const attendanceTheme = getComputedStyle(document.documentElement);
// Resolves theme channels and optional opacity to a color the chart canvas can draw.
const attendanceColor = (token, opacity = 1) => 'rgb(' + attendanceTheme.getPropertyValue('--kl-' + token).trim() + ' / ' + opacity + ')';
Chart.defaults.color = attendanceColor('ink-muted');
