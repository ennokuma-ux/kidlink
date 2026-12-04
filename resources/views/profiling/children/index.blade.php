@extends('profiling.layout')

@php $parentView = request()->routeIs('parent.children.index'); @endphp
@section('title', __($parentView ? 'profiling.my_child' : 'profiling.children'))
@section('page-title', __($parentView ? 'profiling.my_child' : 'profiling.children'))

@section('content')
<div class="space-y-4">
    <x-school-year.feedback />
    @unless($parentView)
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
    @endunless

    @if($students->isEmpty())
        <x-ui.empty-state :message="__('profiling.empty_children')" />
    @else
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @foreach($students as $student)
                <x-ui.card class="flex items-center gap-4">
                    <x-ui.avatar :student="$student" size="md" />
                    <div class="min-w-0">
                        <h2 class="break-words font-semibold">{{ $student->name }}</h2>
                        @unless($parentView)
                            <div class="my-1 flex flex-wrap items-center gap-2 text-sm text-kl-ink-muted">
                                @if($student->date_of_birth)
                                    <span>{{ trans_choice('profiling.age_years', $student->age) }}</span>
                                @endif
                                <x-records.label :token="$student->section_token">{{ $student->section_display }}</x-records.label>
                            </div>
                        @endunless
                        <a class="kl-focus text-sm font-semibold text-kl-primary underline decoration-kl-accent underline-offset-4"
                           href="{{ route($parentView ? 'parent.children.show' : 'children.show', $student) }}">{{ __('profiling.view_profile') }}</a>
                    </div>
                </x-ui.card>
            @endforeach
        </div>
        <x-school-year.pagination :paginator="$students" />
    @endif
</div>
@endsection
