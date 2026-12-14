@extends('layouts.teacher')

@section('title', __('eccd_checklist.edit_details'))
@section('page-title', __('eccd_checklist.title'))
@section('page-subtitle', $evaluation->student->name)

@section('content')
<div class="mx-auto max-w-4xl space-y-5">
    @include('eccd.partials.assessment-heading')
    @include('eccd.partials.feedback')
    <x-ui.page-header :title="__('eccd_checklist.edit_details')" :subtitle="$evaluation->tested_on->toDateString()">
        <x-slot:actions><x-ui.button variant="secondary" :href="route('eccd.evaluations.checklist', $evaluation)">{{ __('eccd_checklist.back_to_checklist') }}</x-ui.button></x-slot:actions>
    </x-ui.page-header>
    <x-ui.card>
        <form method="POST" action="{{ route('eccd.evaluations.update', $evaluation) }}" class="space-y-6">
            @csrf
            @method('PUT')
            <input type="hidden" name="revision" value="{{ $evaluation->revision }}">
            @include('eccd.partials.details-fields')
            <x-ui.button type="submit">{{ __('eccd_checklist.save_details') }}</x-ui.button>
        </form>
    </x-ui.card>
</div>
@endsection
