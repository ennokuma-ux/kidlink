@php
    $firstLabel = $yearList ? __('enrollment.csv.child') : __('enrollment.fields.school_year');
    $columns = [
        $firstLabel, __('enrollment.fields.section_id'), __('enrollment.fields.enrolled_on'),
        __('enrollment.fields.status'), __('enrollment.fields.eligibility'), __('school_year.actions'),
    ];
@endphp

<x-ui.table :columns="$columns" :caption="__('enrollment.enrollments')" :is-empty="$enrollments->isEmpty()">
    <x-slot:empty><x-ui.empty-state :message="__('enrollment.empty')" /></x-slot:empty>
    @foreach($enrollments as $enrollment)
        @php $child = $yearList ? $enrollment->student : $student; @endphp
        <tr>
            <x-ui.table-cell :label="$firstLabel">
                @if($yearList)
                    <a class="kl-focus font-semibold text-kl-primary underline decoration-kl-accent underline-offset-4"
                        href="{{ route('children.show', $child) }}">{{ $child->name }}</a>
                @else
                    {{ $enrollment->schoolYear->label }}
                @endif
            </x-ui.table-cell>
            <x-ui.table-cell :label="$columns[1]">{{ $enrollment->section?->display_name ?? __('enrollment.unknown_section') }}</x-ui.table-cell>
            <x-ui.table-cell :label="$columns[2]">{{ $enrollment->enrolled_on?->toDateString() }}</x-ui.table-cell>
            <x-ui.table-cell :label="$columns[3]"><x-ui.badge>{{ $enrollment->status->label() }}</x-ui.badge></x-ui.table-cell>
            <x-ui.table-cell :label="$columns[4]">
                <x-ui.badge :variant="$enrollment->eligibility === \App\Modules\Enrollment\Enums\Eligibility::Eligible ? 'success' : 'warning'">
                    {{ $enrollment->eligibility->label() }}
                </x-ui.badge>
            </x-ui.table-cell>
            <x-ui.table-cell :label="$columns[5]">
                <x-ui.button size="sm" variant="secondary" :href="route('children.enrollments.show', [$child, $enrollment])">{{ __('enrollment.view') }}</x-ui.button>
            </x-ui.table-cell>
        </tr>
    @endforeach
</x-ui.table>
<x-school-year.pagination :paginator="$enrollments" />
