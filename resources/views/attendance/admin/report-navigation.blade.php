<nav class="flex flex-wrap items-center gap-2" aria-label="{{ __('attendance.reports_title') }}" data-no-print>
    <x-ui.button size="sm" :variant="request()->routeIs('admin.attendance.reports.daily') ? 'primary' : 'secondary'"
        :href="route('admin.attendance.reports.daily', ['section' => $section?->id])">{{ __('attendance.daily') }}</x-ui.button>
    <x-ui.button size="sm" :variant="request()->routeIs('admin.attendance.reports.monthly') ? 'primary' : 'secondary'"
        :href="route('admin.attendance.reports.monthly', ['section' => $section?->id])">{{ __('attendance.monthly') }}</x-ui.button>
</nav>
