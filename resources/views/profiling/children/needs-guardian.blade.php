@extends('profiling.layout')

@section('title', __('records.needs_guardian'))
@section('page-title', __('records.needs_guardian'))

@section('content')
<x-ui.card class="space-y-4">
    <form method="GET" action="{{ route('children.needs-guardian') }}" class="flex flex-wrap items-end gap-3">
        <x-ui.field name="q" type="search" :label="__('profiling.search_children')" :value="$search" />
        @if(auth()->user()->role === 'teacher')
            <x-records.filters :sections="$sections" />
        @endif
        <x-ui.button type="submit">{{ __('audit.filter') }}</x-ui.button>
    </form>
    <ul class="divide-y divide-kl-border/40">
        @forelse($students as $student)
            <li class="flex flex-wrap items-center justify-between gap-3 py-3">
                <span class="font-semibold">{{ $student->name }}</span>
                <x-records.label :token="$student->section_token">{{ $student->section_display }}</x-records.label>
                <x-ui.button size="sm" variant="secondary" :href="route('children.guardians.index', $student)">{{ __('records.fix_guardian') }}</x-ui.button>
            </li>
        @empty
            <li><x-ui.empty-state :message="__('records.no_missing_guardians')" /></li>
        @endforelse
    </ul>
    <x-school-year.pagination :paginator="$students" />
</x-ui.card>
@endsection
