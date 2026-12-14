@extends('profiling.layout')

@section('title', __('enrollment.history'))
@section('page-title', __('enrollment.history'))
@section('page-subtitle', $student->name)

@section('content')
<div class="space-y-7">
    <x-school-year.feedback />
    <x-profiling.child-nav :student="$student" />
    <x-ui.page-header :title="$student->name">
        @if($activeYear)
            <x-slot:actions>
                <x-ui.button :href="route('children.enrollments.create', $student)">{{ __('enrollment.add') }}</x-ui.button>
            </x-slot:actions>
        @endif
    </x-ui.page-header>
    <x-ui.card>
        @include('enrollment.table', ['yearList' => false])
    </x-ui.card>
</div>
@endsection
