@extends('profiling.layout')

@section('title', __('profiling.attendance'))
@section('page-title', __('profiling.attendance'))
@section('page-subtitle', $student->name)

@section('content')
<div class="space-y-7">
    <x-profiling.child-nav :student="$student" />
    <x-ui.page-header :title="$student->name" />
    <x-ui.card>
        @if(auth()->user()->role === 'teacher')
            <form method="GET" action="{{ route('children.attendance', $student) }}" class="mb-4 flex flex-wrap items-end gap-3">
                <x-records.filters :sections="$sections" historical />
                <x-ui.button type="submit" variant="secondary">{{ __('audit.filter') }}</x-ui.button>
            </form>
        @endif
        <x-ui.table :columns="[__('profiling.date'), __('profiling.status')]" :caption="__('profiling.attendance')" :is-empty="$records->isEmpty()">
            <x-slot:empty><x-ui.empty-state :message="__('profiling.attendance_empty')" /></x-slot:empty>
            @foreach($records as $record)
                <tr>
                    <x-ui.table-cell :label="__('profiling.date')">{{ $record->date?->toDateString() }}</x-ui.table-cell>
                    <x-ui.table-cell :label="__('profiling.status')"><x-attendance.mark :status="$record->recordedStatus()" /></x-ui.table-cell>
                </tr>
            @endforeach
        </x-ui.table>
        <x-school-year.pagination :paginator="$records" />
    </x-ui.card>
</div>
@endsection
