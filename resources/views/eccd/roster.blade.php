@extends('layouts.teacher')

@section('title', __('eccd_checklist.title'))
@section('page-title', __('eccd_checklist.title'))

@section('content')
<div class="mx-auto max-w-4xl space-y-5">
    <x-ui.page-header :title="__('eccd_checklist.roster')" :subtitle="__('eccd_checklist.roster_help')" />
    @include('eccd.partials.feedback')
    <x-ui.card>
        <form method="GET" action="{{ route('teacher.eccd.index') }}" class="mb-5 flex flex-wrap items-end gap-3">
            <x-ui.field name="q" :label="__('eccd_checklist.find_child')" :value="$search" type="search" class="w-full sm:w-72" />
            <x-records.filters :sections="$sections" />
            <x-profiling.field field="sex" :label="__('profiling.fields.sex')" as="select" :placeholder="__('records.all_sexes')"
                :options="\App\Modules\Profiling\Enums\StudentSex::cases()" :values="request()->only('sex')" />
            <x-profiling.field field="sort" :label="__('profiling.sort_by')" as="select"
                :options="\App\Modules\Profiling\Enums\StudentAccountSort::cases()"
                :values="['sort' => request('sort', 'name_asc')]" />
            <x-ui.button type="submit">{{ __('audit.filter') }}</x-ui.button>
        </form>
        <ul class="divide-y divide-kl-border/40">
            @forelse($children as $student)
                <li>
                    <a href="{{ route('children.eccd', $student) }}" class="kl-focus flex min-h-16 items-center gap-3 rounded-lg px-3 py-2 hover:bg-kl-surface-muted">
                        <x-ui.avatar :student="$student" />
                        <div class="flex-1 space-y-1">
                            <p class="font-semibold">{{ $student->name }}</p>
                            @include('eccd.partials.term-statuses', ['entries' => $termStatuses[$student->id] ?? []])
                        </div>
                        <x-records.label :token="$student->section_token">{{ $student->section_display }}</x-records.label>
                        <x-icon name="arrow-forward" class="size-5" />
                    </a>
                </li>
            @empty
                <li><x-ui.empty-state :message="__('eccd_checklist.no_children')" /></li>
            @endforelse
        </ul>
        <x-school-year.pagination :paginator="$children" />
    </x-ui.card>
</div>
@endsection
