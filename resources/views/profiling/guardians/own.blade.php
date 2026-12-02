@extends('profiling.layout')

@section('title', __('profiling.my_details'))
@section('page-title', __('profiling.my_details'))

@section('content')
<x-ui.button :href="route('notifications.settings.edit')" variant="secondary" class="mb-4">{{ __('notifications.settings') }}</x-ui.button>
<div class="max-w-3xl space-y-4">
    <x-school-year.feedback />
    <x-ui.card class="space-y-4">
        <x-ui.page-header :title="$guardian->name" />
        <form method="POST" action="{{ route('parent.details.update') }}" class="space-y-4">
            @csrf
            @method('PUT')
            <div class="grid gap-4 sm:grid-cols-2">
                @include('profiling.guardians.details-fields', ['values' => $guardian->attributesToArray()])
            </div>
            <x-ui.button type="submit">{{ __('profiling.save') }}</x-ui.button>
        </form>
    </x-ui.card>
</div>
@endsection
