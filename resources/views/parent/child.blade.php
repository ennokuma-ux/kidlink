@extends('layouts.parent')

@section('title', __('profiling.my_child'))
@section('page-title', __('profiling.my_child'))

@php
    $enrollment = $student->currentEnrollment;
    $cdw = $enrollment?->section?->teacher ?? $student->teacher;
    $schoolYear = $enrollment?->schoolYear?->label ?? $student->academic_year;
@endphp
@section('page-subtitle', implode(' · ', array_filter([$student->name, $student->section_display, $schoolYear])))

@section('content')
<div class="space-y-6">
    <x-school-year.feedback />
    <x-parent.banner :title="$student->name" variant="warning">
        <x-slot:avatar><x-ui.avatar :student="$student" size="md" /></x-slot:avatar>
        <x-slot:status>
            <x-ui.badge :variant="$student->is_active ? 'success' : 'neutral'">
                {{ $enrollment?->status?->label() ?? __($student->is_active ? 'parent_ui.active_child' : 'parent_ui.inactive_child') }}
            </x-ui.badge>
        </x-slot:status>
        <x-slot:action>
            <div class="flex flex-wrap gap-2">
                @unless(request()->routeIs('parent.children.index'))
                    <x-ui.button size="sm" variant="secondary" :href="route('parent.children.index')">{{ __('parent_ui.choose_child') }}</x-ui.button>
                @endunless
                @if($student->is_active)
                    <x-ui.button size="sm" variant="secondary" :href="route('parent.interventions.index', ['child_id' => $student->id])">{{ __('interventions.title') }}</x-ui.button>
                @endif
            </div>
        </x-slot:action>
        @if($student->date_of_birth)
            {{ __('parent_ui.birth_and_age', ['birth' => $student->date_of_birth->translatedFormat('M j, Y'), 'age' => trans_choice('profiling.age_years', $student->age)]) }}
        @endif
    </x-parent.banner>

    <div class="grid items-start gap-6 xl:grid-cols-2">
        <x-ui.card :title="__('parent_ui.classroom_details')">
            <dl class="grid gap-3 sm:grid-cols-2">
                @foreach([
                    __('school_year.sections') => $student->section_display,
                    __('parent_ui.cdw') => $cdw?->full_name,
                    __('enrollment.fields.school_year') => $schoolYear,
                    __('parent_ui.enrolled_on') => ($enrollment?->enrolled_on ?? $student->enrolled_date)?->translatedFormat('M j, Y'),
                ] as $label => $value)
                    <div class="rounded-2xl bg-kl-surface-muted p-4">
                        <dt class="text-sm font-semibold text-kl-ink-muted">{{ $label }}</dt>
                        <dd class="mt-1 break-words font-semibold">{{ $value ?: __('design.not_available') }}</dd>
                    </div>
                @endforeach
            </dl>
        </x-ui.card>
        @if($student->is_active)
            @include('profiling.children.parent-photo-form')
        @endif
    </div>

    <x-ui.card :title="__('profiling.guardians')">
        @php($columns = [__('parent_ui.guardian_name'), __('profiling.fields.relationship'), __('profiling.fields.contact'), __('attendance.status')])
        <x-ui.table :columns="$columns" :caption="__('profiling.guardians')" :is-empty="$guardians->isEmpty()">
            <x-slot:empty><x-ui.empty-state :message="__('profiling.guardian_empty')" /></x-slot:empty>
            @foreach($guardians as $guardian)
                <tr>
                    <x-ui.table-cell :label="$columns[0]">{{ $guardian->name }}</x-ui.table-cell>
                    <x-ui.table-cell :label="$columns[1]">{{ \App\Modules\Profiling\Enums\GuardianRelationship::tryFrom((string) $guardian->pivot->relationship)?->label() ?? __('design.not_available') }}</x-ui.table-cell>
                    <x-ui.table-cell :label="$columns[2]" mono>{{ $guardian->contact ?: __('design.not_available') }}</x-ui.table-cell>
                    <x-ui.table-cell :label="$columns[3]">
                        @if($guardian->pivot->is_primary)
                            <x-ui.badge variant="success">{{ __('profiling.primary_guardian') }}</x-ui.badge>
                        @endif
                    </x-ui.table-cell>
                </tr>
            @endforeach
        </x-ui.table>
        <x-school-year.pagination :paginator="$guardians" />
    </x-ui.card>

    <x-ui.card :title="__('profiling.child_profile')">
        @include('profiling.children.profile-facts')
    </x-ui.card>
    @include('eccd.partials.child-progress')
</div>
@endsection
