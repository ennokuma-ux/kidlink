@props(['year', 'variant' => null, 'compact' => false])

<x-ui.badge :variant="$variant ?? ($year ? 'success' : 'warning')">
    @if($compact)
        <x-icon name="graduation-cap" class="size-4" />
    @endif
    <span @class(['sr-only xl:not-sr-only' => $compact])>{{ $year ? __('school_year.year_badge', ['label' => $year->label]) : __('school_year.no_active') }}</span>
</x-ui.badge>
