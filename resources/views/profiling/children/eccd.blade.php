@extends('profiling.layout')

@section('title', __('profiling.eccd'))
@section('page-title', __('profiling.eccd'))

@section('content')
<div class="space-y-4">
    <x-profiling.child-nav :student="$student" />
    <x-ui.page-header :title="$student->name">
        @if(auth()->user()->role === 'teacher')
            <x-slot:actions>
                <x-ui.button size="sm" variant="secondary" :href="route('teacher.eccd.index', ['student_id' => $student->id])">{{ __('profiling.eccd') }}</x-ui.button>
            </x-slot:actions>
        @endif
    </x-ui.page-header>
    <x-ui.card>
        <x-ui.table :columns="[__('profiling.date'), __('profiling.domain'), __('profiling.indicator'), __('profiling.status'), __('profiling.notes')]"
            :caption="__('profiling.eccd')" :is-empty="$records->isEmpty()">
            <x-slot:empty><x-ui.empty-state :message="__('profiling.eccd_empty')" /></x-slot:empty>
            @foreach($records as $record)
                <tr>
                    <x-ui.table-cell :label="__('profiling.date')">{{ $record->assessed_at?->toDateString() ?? __('profiling.unspecified') }}</x-ui.table-cell>
                    <x-ui.table-cell :label="__('profiling.domain')">{{ $record->domain }}</x-ui.table-cell>
                    <x-ui.table-cell :label="__('profiling.indicator')">{{ $record->indicator }}</x-ui.table-cell>
                    <x-ui.table-cell :label="__('profiling.status')">{{ $record->status }}</x-ui.table-cell>
                    <x-ui.table-cell :label="__('profiling.notes')">{{ $record->notes }}</x-ui.table-cell>
                </tr>
            @endforeach
        </x-ui.table>
        <x-school-year.pagination :paginator="$records" />
    </x-ui.card>
</div>
@endsection
