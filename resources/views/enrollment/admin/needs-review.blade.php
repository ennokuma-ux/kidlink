@extends('profiling.layout')

@section('title', __('enrollment.needs_review'))
@section('page-title', __('enrollment.needs_review'))

@section('content')
<div class="space-y-4">
    <x-ui.page-header :title="__('enrollment.needs_review')" :subtitle="__('enrollment.needs_review_help')" />
    <x-ui.card>
        <x-ui.table :columns="[__('enrollment.csv.child'), __('enrollment.legacy_year'), __('enrollment.legacy_section')]"
            :caption="__('enrollment.needs_review')" :is-empty="$students->isEmpty()">
            <x-slot:empty><x-ui.empty-state :message="__('profiling.empty_children')" /></x-slot:empty>
            @foreach($students as $student)
                <tr>
                    <x-ui.table-cell :label="__('enrollment.csv.child')">
                        <a class="kl-focus font-semibold text-kl-primary underline decoration-kl-accent underline-offset-4"
                           href="{{ route('children.show', $student) }}">{{ $student->name }}</a>
                    </x-ui.table-cell>
                    <x-ui.table-cell :label="__('enrollment.legacy_year')">{{ $student->academic_year }}</x-ui.table-cell>
                    <x-ui.table-cell :label="__('enrollment.legacy_section')">{{ $student->class_name ?? __('profiling.unspecified') }}</x-ui.table-cell>
                </tr>
            @endforeach
        </x-ui.table>
        <x-school-year.pagination :paginator="$students" />
    </x-ui.card>
</div>
@endsection
