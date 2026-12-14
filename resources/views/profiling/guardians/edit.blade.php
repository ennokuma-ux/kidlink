@extends('profiling.layout')

@php
    $heading = __($guardian ? 'profiling.edit_guardian' : 'profiling.add_guardian');
    $values = $guardian ? [
        'date_of_birth' => $guardian->date_of_birth?->toDateString(),
        'relationship' => $link->relationship,
        'is_primary' => $link->is_primary,
    ] + $guardian->attributesToArray() : [];
@endphp

@section('title', $heading)
@section('page-title', $heading)
@section('page-subtitle', $student->name)

@section('content')
<div class="space-y-7">
    <x-school-year.feedback />
    <x-profiling.child-nav :student="$student" />
    <x-ui.card class="space-y-4">
        <x-ui.page-header :title="$heading" :subtitle="$student->name" />
        <form method="POST" action="{{ $guardian ? route('children.guardians.update', [$student, $guardian]) : route('children.guardians.store', $student) }}" class="space-y-4">
            @csrf
            @if($guardian) @method('PUT') @endif
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach(['last_name', 'first_name', 'middle_name'] as $field)
                    <x-profiling.field :field="$field" :values="$values" :required="$field !== 'middle_name'" />
                @endforeach
                <x-profiling.field field="date_of_birth" type="date" :max="today()->toDateString()" :values="$values" />
                @include('profiling.guardians.details-fields')
                @unless($guardian)
                    <x-profiling.field field="login_email" type="email" :help="__('profiling.guardian_login_help').' '.__('profiling.guardian_account_link_help')" />
                @endunless
                @include('profiling.guardians.link-fields')
            </div>
            <p class="text-sm text-kl-ink-muted">{{ __('profiling.guardian_address_help') }}</p>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach(array_keys(\App\Modules\Profiling\ChildProfileRules::address()) as $field)
                    <x-profiling.field :field="$field" :values="$values" />
                @endforeach
            </div>
            <div class="flex flex-wrap gap-2">
                <x-ui.button type="submit">{{ __('profiling.save') }}</x-ui.button>
                <x-ui.button variant="secondary" :href="route('children.guardians.index', $student)">{{ __('profiling.cancel') }}</x-ui.button>
            </div>
        </form>
    </x-ui.card>
</div>
@endsection
