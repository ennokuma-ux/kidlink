@extends('profiling.layout')

@php $parentView = request()->routeIs('parent.children.index'); @endphp
@section('title', __($parentView ? 'profiling.my_child' : 'profiling.children'))
@section('page-title', __($parentView ? 'profiling.my_child' : 'profiling.children'))

@unless($parentView)
    @section('page-subtitle', __('admin_revision.child_sub'))
@endunless

@section('content')
<div class="space-y-6">
    <x-school-year.feedback />
    @unless($parentView)
        @php
            $chipFilters = array_diff_key($filters, ['section' => true]);
            $chips = [[
                'label' => __('admin_revision.all_sections'), 'count' => $allCount,
                'href' => route('admin.children.index', $chipFilters), 'active' => !isset($filters['section']),
            ]];
            foreach ($sections as $section) {
                $chips[] = [
                    'label' => $section->display_name, 'count' => $sectionCounts[$section->id] ?? 0,
                    'href' => route('admin.children.index', $chipFilters + ['section' => $section->id]),
                    'active' => (int) ($filters['section'] ?? 0) === $section->id,
                ];
            }
            $columns = [__('profiling.children'), __('school_year.sections'), __('profiling.primary_guardian'), __('admin_revision.eccd_status')];
        @endphp
        <div class="flex flex-wrap items-center justify-between gap-3">
            <x-ui.chips :items="$chips" :label="__('school_year.sections')" />
            <x-ui.button :href="route('admin.users.index', ['create' => 'child'])">{{ __('admin_revision.enroll_child') }}</x-ui.button>
        </div>
        <x-ui.card class="space-y-3">
        <x-ui.button variant="secondary" :href="route('children.needs-guardian')">{{ __('records.needs_guardian') }}</x-ui.button>
        <form method="GET" action="{{ route('admin.children.index') }}" class="flex flex-wrap items-end gap-3">
            <x-ui.field name="q" :label="__('profiling.search_children')" :value="$search" type="search" class="w-full sm:w-72" />
            <x-records.filters :sections="$sections" />
            <x-profiling.field field="sex" :label="__('profiling.fields.sex')" as="select" :placeholder="__('records.all_sexes')"
                :options="\App\Modules\Profiling\Enums\StudentSex::cases()" :values="request()->only('sex')" />
            <x-profiling.field field="sort" :label="__('profiling.sort_by')" as="select"
                :options="\App\Modules\Profiling\Enums\StudentAccountSort::cases()"
                :values="['sort' => request('sort') ?? \App\Modules\Profiling\Enums\StudentAccountSort::NameAscending->value]" />
            <x-ui.button type="submit">{{ __('audit.filter') }}</x-ui.button>
        </form>
        </x-ui.card>
    @endunless

    @if(!$parentView)
        <x-ui.card :title="__('admin_revision.enrolled_learners')">
            <x-ui.table :columns="$columns" :caption="__('profiling.children')" :is-empty="$students->isEmpty()">
                <x-slot:empty><x-ui.empty-state :message="__('profiling.empty_children')" /></x-slot:empty>
                @foreach($students as $student)
                    @php($band = $student->latestFinalizedEvaluation?->interpretation)
                    <tr role="row">
                        <x-ui.table-cell :label="$columns[0]">
                            <div class="flex min-w-0 items-center gap-3">
                                <x-ui.avatar :student="$student" />
                                <div>
                                    <p class="break-words font-semibold">{{ $student->name }}</p>
                                    @if($student->date_of_birth)
                                        <p class="text-kl-ink-muted">{{ trans_choice('profiling.age_years', $student->age) }}</p>
                                    @endif
                                    <a class="kl-touch kl-focus inline-flex items-center font-semibold text-kl-primary underline" href="{{ route('children.show', $student) }}">{{ __('profiling.view_profile') }}</a>
                                </div>
                            </div>
                        </x-ui.table-cell>
                        <x-ui.table-cell :label="$columns[1]"><x-records.label :token="$student->section_token">{{ $student->section_display }}</x-records.label></x-ui.table-cell>
                        <x-ui.table-cell :label="$columns[2]">{{ $student->primaryGuardians->first()?->name ?? __('design.not_available') }}</x-ui.table-cell>
                        <x-ui.table-cell :label="$columns[3]">
                            @if($band)
                                <x-records.label :token="\App\Support\RecordColors::token('band', $band->range_label)">{{ $band->label }}</x-records.label>
                            @else
                                <x-ui.badge>{{ __('admin_revision.not_assessed') }}</x-ui.badge>
                            @endif
                        </x-ui.table-cell>
                    </tr>
                @endforeach
            </x-ui.table>
            <x-school-year.pagination :paginator="$students" />
        </x-ui.card>
    @elseif($students->isEmpty())
        <x-ui.empty-state :message="__('profiling.empty_children')" />
    @else
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @foreach($students as $student)
                <x-ui.card class="flex items-center gap-4">
                    <x-ui.avatar :student="$student" size="md" />
                    <div class="min-w-0">
                        <h2 class="break-words font-semibold">{{ $student->name }}</h2>
                        <a class="kl-focus text-sm font-semibold text-kl-primary underline decoration-kl-accent underline-offset-4"
                           href="{{ route('parent.children.show', $student) }}">{{ __('profiling.view_profile') }}</a>
                    </div>
                </x-ui.card>
            @endforeach
        </div>
        <x-school-year.pagination :paginator="$students" />
    @endif
</div>
@endsection
