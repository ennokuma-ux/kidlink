@props(['status'])

<x-ui.badge :variant="match ($status) {
    \App\Modules\SchoolYear\Enums\SchoolYearStatus::Draft => 'info',
    \App\Modules\SchoolYear\Enums\SchoolYearStatus::Active => 'success',
    \App\Modules\SchoolYear\Enums\SchoolYearStatus::Closed => 'neutral',
}">
    {{ __('school_year.status.'.$status->value) }}
</x-ui.badge>
