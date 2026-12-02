@extends('profiling.layout')

@php
    $isChild = $role === \App\Modules\Profiling\Enums\RequestedAccountRole::Child;
    $title = __($isChild ? 'profiling.request_child' : 'profiling.request_parent');
    $childDraft = $retry?->payload['child'] ?? ($retry ? [
        'first_name' => $retry->first_name, 'last_name' => $retry->last_name, 'sex' => $retry->sex,
        'date_of_birth' => $retry->date_of_birth, 'dominant_hand' => $retry->dominant_hand,
    ] : []);
    $enrollmentDraft = $retry?->payload['enrollment'] ?? [];
@endphp

@section('title', $title)
@section('page-title', $title)

@section('content')
<div class="space-y-4">
    <div class="flex flex-wrap gap-2">
        <x-ui.button variant="secondary" size="sm" :href="route('teacher.accounts.index')">{{ __('profiling.back') }}</x-ui.button>
        <x-ui.button variant="secondary" size="sm" :href="route('teacher.account-requests.create', ['role' => $isChild ? 'parent' : 'student'])">
            {{ __($isChild ? 'profiling.request_parent' : 'profiling.request_child') }}
        </x-ui.button>
    </div>
    <x-ui.page-header :title="$title" :subtitle="__($isChild ? 'profiling.request_intro' : 'profiling.request_parent_intro')" />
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
        <form method="POST" action="{{ route('teacher.account-requests.store') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="role" value="{{ $role->value }}">
            @if($isChild)
                <input type="hidden" name="school_year_id" value="{{ $year->id }}">
                <x-ui.card class="space-y-4">
                    <x-ui.page-header :title="__('profiling.identifying_information')" />
                    @include('profiling.children.fields', ['profile' => $childDraft, 'prefix' => 'child'])
                </x-ui.card>
                <x-ui.card class="space-y-4">
                    <x-ui.page-header :title="__('profiling.guardians')" />
                    <p class="text-sm text-kl-ink-muted">{{ __('profiling.guardian_login_help') }}</p>
                    @include('profiling.guardians.request-rows', ['draftGuardians' => $retry?->payload['guardians'] ?? []])
                </x-ui.card>
                @include('enrollment.fields', ['values' => $enrollmentDraft, 'prefix' => 'enrollment', 'editing' => false])
            @else
                <x-ui.card class="grid gap-4 sm:grid-cols-2">
                    <x-profiling.field field="first_name" :values="$retry?->attributesToArray() ?? []" required />
                    <x-profiling.field field="last_name" :values="$retry?->attributesToArray() ?? []" required />
                    <x-ui.field name="email" :label="__('teacher.email')" type="email" :value="old('email', $retry?->email)" required />
                    <x-profiling.field field="contact" :values="$retry?->attributesToArray() ?? []" type="tel" />
                    <x-ui.field name="password" :label="__('profiling.fields.password')" type="password" autocomplete="new-password"
                        :minlength="config('kidlink.ui.password_min_length')" :help="__('profiling.parent_password_help')" />
                </x-ui.card>
            @endif
            <x-ui.button type="submit">{{ __('profiling.request_submit') }}</x-ui.button>
        </form>
    @endif
</div>
@endsection
