@extends('layouts.teacher')

@section('title', __('eccd_checklist.title'))
@section('page-title', __('eccd_checklist.title'))
@section('page-subtitle', $term?->label() ?? __('cdw.no_current_term'))

@section('content')
<div class="space-y-6" data-eccd-page>
    <div class="flex flex-wrap gap-2" role="group" aria-label="{{ __('cdw.domain_chips') }}">
        @foreach($domains as $domain)
            @php($variant = config('kidlink.eccd.domain_tints.'.$domain, 'info'))
            <x-ui.badge :variant="$variant">{{ __('eccd.domain_'.$domain) }}</x-ui.badge>
        @endforeach
    </div>
    @include('eccd.partials.feedback')
    <x-ui.card :title="__('eccd_checklist.roster')" :subtitle="__('eccd_checklist.roster_help')">
        <form method="GET" action="{{ route('teacher.eccd.index') }}" class="mb-5 flex flex-wrap items-end gap-3">
            <x-ui.field name="q" :label="__('eccd_checklist.find_child')" :value="$search" type="search" class="w-full sm:w-72" />
            <x-records.filters :sections="$sections" />
            <x-profiling.field field="sex" :label="__('profiling.fields.sex')" as="select" :placeholder="__('records.all_sexes')"
                :options="\App\Modules\Profiling\Enums\StudentSex::cases()" :values="request()->only('sex')" />
            <x-profiling.field field="sort" :label="__('profiling.sort_by')" as="select"
                :options="\App\Modules\Profiling\Enums\StudentAccountSort::cases()"
                :values="['sort' => request('sort', 'name_asc')]" />
            <x-ui.filter-actions :reset="route('teacher.eccd.index')" />
        </form>
        <x-ui.table :caption="__('eccd_checklist.roster')" :is-empty="$children->isEmpty()"
            :columns="[__('cdw.learner'), __('records.section'), __('cdw.term_status'), __('cdw.checklist_progress'), __('cdw.official_band'), __('eccd_terms.title')]">
            <x-slot:empty><x-ui.empty-state :message="__('eccd_checklist.no_children')" /></x-slot:empty>
            @foreach($children as $student)
                @php($checklist = $currentChecklists->get($student->id))
                <tr role="row">
                    <x-ui.table-cell :label="__('cdw.learner')">
                        <a href="{{ route('children.eccd', $student) }}" class="kl-focus flex items-center gap-2 font-semibold text-kl-primary underline">
                            <x-ui.avatar :student="$student" alt="" />{{ $student->name }}
                        </a>
                    </x-ui.table-cell>
                    <x-ui.table-cell :label="__('records.section')">
                        <x-records.label :token="$student->section_token">{{ $student->section_display }}</x-records.label>
                    </x-ui.table-cell>
                    <x-ui.table-cell :label="__('cdw.term_status')">
                        @if($term)
                            @include('eccd.partials.current-term-status')
                        @else
                            {{ __('cdw.no_value') }}
                        @endif
                    </x-ui.table-cell>
                    <x-ui.table-cell :label="__('cdw.checklist_progress')" mono>
                        @include('eccd.partials.current-term-progress')
                    </x-ui.table-cell>
                    <x-ui.table-cell :label="__('cdw.official_band')">
                        @if($checklist?->interpretation)
                            <x-records.label :token="\App\Support\RecordColors::token('band', $checklist->interpretation->range_label)">
                                {{ $checklist->interpretation->label }}
                            </x-records.label>
                        @else
                            {{ __('cdw.no_value') }}
                        @endif
                    </x-ui.table-cell>
                    <x-ui.table-cell :label="__('eccd_terms.title')">
                        @include('eccd.partials.term-statuses', ['entries' => $termStatuses[$student->id] ?? []])
                    </x-ui.table-cell>
                </tr>
            @endforeach
        </x-ui.table>
        <x-school-year.pagination :paginator="$children" />
    </x-ui.card>
    @include('eccd.partials.roster-charts')
</div>
@endsection
