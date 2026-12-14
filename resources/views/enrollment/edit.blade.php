@extends('profiling.layout')

@php
    $editing = $enrollment !== null;
    $heading = __($editing ? 'enrollment.edit' : 'enrollment.add');
    $values = $editing ? ['enrolled_on' => $enrollment->enrolled_on?->toDateString()] + $enrollment->attributesToArray() : [];
@endphp

@section('title', $heading)
@section('page-title', $heading)
@section('page-subtitle', $student->name)

@section('content')
<div class="space-y-7">
    <x-profiling.child-nav :student="$student" />
    <x-ui.page-header :title="$student->name" />
    @if($errors->any())
        <x-ui.alert variant="danger">
            <ul class="list-disc pl-5">
                @foreach($errors->all() as $error) <li>{{ $error }}</li> @endforeach
            </ul>
        </x-ui.alert>
    @endif
    @if($year === null)
        <x-ui.alert variant="warning">{{ __('enrollment.errors.active_year') }}</x-ui.alert>
    @else
        @if($warning ?? null)
            <x-ui.alert variant="warning">{{ $warning }}</x-ui.alert>
        @endif
        <form method="POST" action="{{ $editing ? route('children.enrollments.update', [$student, $enrollment]) : route('children.enrollments.store', $student) }}" class="space-y-4">
            @csrf
            @if($editing)
                @method('PUT')
            @endif
            <x-school-year.year-select :year="$year" :locked="$editing" />
            <x-profiling.age-group-select :value="old('age_group', \App\Support\SectionPlacement::forMonths(\App\Modules\Enrollment\AgeAtSchoolStart::months($student->date_of_birth->toDateString(), $year->starts_on)))" />
            @include('enrollment.fields')
            <div class="flex flex-wrap gap-2">
                <x-ui.button type="submit">{{ __('profiling.save') }}</x-ui.button>
                <x-ui.button variant="secondary" :href="route('children.enrollments.index', $student)">{{ __('profiling.cancel') }}</x-ui.button>
            </div>
        </form>
    @endif
</div>
@endsection
