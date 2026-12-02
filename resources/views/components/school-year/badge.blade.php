@props(['year'])

<x-ui.badge :variant="$year ? 'success' : 'warning'">
    {{ $year ? __('school_year.year_badge', ['label' => $year->label]) : __('school_year.no_active') }}
</x-ui.badge>
