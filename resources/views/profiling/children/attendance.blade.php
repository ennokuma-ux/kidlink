@extends('profiling.layout')

@section('title', __('profiling.attendance'))
@section('page-title', __('profiling.attendance'))

@section('content')
<div class="space-y-4">
    <x-profiling.child-nav :student="$student" />
    <x-ui.page-header :title="$student->name" />
    <x-ui.card>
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
