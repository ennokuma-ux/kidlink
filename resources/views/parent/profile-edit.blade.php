@extends('layouts.parent')

@section('title', __('profiling.my_details'))
@section('page-title', __('profiling.my_details'))

@section('content')
<div class="space-y-6">
    <x-school-year.feedback />
    <form method="POST" action="{{ route('parent.details.update') }}" class="space-y-6">
        @csrf
        @method('PUT')
        <x-parent.banner :title="$guardian->name">
            <x-slot:avatar>
                <x-ui.avatar :initials="mb_strtoupper(mb_substr($guardian->first_name, 0, 1).mb_substr($guardian->last_name, 0, 1))" size="md" />
            </x-slot:avatar>
            <x-slot:action>
                <x-ui.button type="submit"><x-icon name="checkmark" class="size-4" />{{ __('parent_ui.save_changes') }}</x-ui.button>
            </x-slot:action>
            {{ $user->email }}
        </x-parent.banner>
        <x-ui.card :title="__('parent_ui.contact_information')">
            <div class="grid gap-4 sm:grid-cols-2">
                @include('profiling.guardians.details-fields', ['values' => $guardian->attributesToArray()])
            </div>
        </x-ui.card>
    </form>
</div>
@endsection
