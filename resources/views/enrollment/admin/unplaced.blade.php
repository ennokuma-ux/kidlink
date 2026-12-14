@extends('profiling.layout')

@section('title', __('hardening.unplaced_children'))
@section('page-title', __('hardening.unplaced_children'))
@section('page-subtitle', $year->label)

@section('content')
<div class="space-y-7">
    <x-school-year.feedback />
    <x-ui.page-header :title="__('hardening.unplaced_children')" :subtitle="$year->label">
        <x-slot:actions>
            <x-ui.button size="sm" variant="secondary" :href="route('admin.school-years.enrollments.index', $year)">{{ __('enrollment.enrollments') }}</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>
    <x-ui.card>
        <form method="POST" action="{{ route('admin.school-years.enrollments.place', $year) }}" class="space-y-4">
            @csrf
            <x-ui.table :columns="[__('attendance.child'), __('school_year.fields.teacher_id'), __('enrollment.fields.age_months_at_start'), __('hardening.suggested_section'), __('school_year.actions')]"
                :caption="__('hardening.unplaced_children')" :is-empty="$enrollments->isEmpty()">
                <x-slot:empty><x-ui.empty-state :message="__('hardening.no_unplaced_children')" /></x-slot:empty>
                @foreach($enrollments as $enrollment)
                    <tr>
                        <x-ui.table-cell :label="__('attendance.child')">
                            @if($enrollment->suggestedSection)
                                <label class="inline-flex items-center gap-2">
                                    <input type="checkbox" name="enrollment_ids[]" value="{{ $enrollment->id }}"
                                        @checked(in_array($enrollment->id, (array) old('enrollment_ids', [])))>
                                    {{ $enrollment->student->name }}
                                </label>
                            @else
                                {{ $enrollment->student->name }}
                            @endif
                        </x-ui.table-cell>
                        <x-ui.table-cell :label="__('school_year.fields.teacher_id')">{{ $enrollment->student->teacher?->full_name ?? __('school_year.unassigned') }}</x-ui.table-cell>
                        <x-ui.table-cell :label="__('enrollment.fields.age_months_at_start')">{{ $enrollment->age_months_at_start }}</x-ui.table-cell>
                        <x-ui.table-cell :label="__('hardening.suggested_section')">{{ $enrollment->suggestedSection?->display_name ?? __('hardening.no_suggested_section') }}</x-ui.table-cell>
                        <x-ui.table-cell :label="__('school_year.actions')">
                            <x-ui.button size="sm" variant="secondary" :href="route('children.enrollments.edit', [$enrollment->student, $enrollment])">{{ __('school_year.edit') }}</x-ui.button>
                        </x-ui.table-cell>
                    </tr>
                @endforeach
            </x-ui.table>
            @if($enrollments->contains(fn ($enrollment) => $enrollment->suggestedSection !== null))
                <x-ui.button type="submit">{{ __('hardening.place_selected') }}</x-ui.button>
            @endif
        </form>
        <x-school-year.pagination :paginator="$enrollments" />
    </x-ui.card>
</div>
@endsection
