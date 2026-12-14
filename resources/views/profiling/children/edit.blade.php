@extends('profiling.layout')

@section('title', __('profiling.edit_child'))
@section('page-title', __('profiling.edit_child'))
@section('page-subtitle', $student->name)

@section('content')
<div class="space-y-7">
    <x-school-year.feedback />
    <x-profiling.child-nav :student="$student" />

    <x-ui.card class="space-y-4">
        <x-ui.page-header :title="__('profiling.photo')" />
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start">
            <x-ui.avatar :student="$student" size="lg" />
            <div class="min-w-0 grow space-y-3">
                @if($student->photo_consent_at)
                    <p class="text-sm text-kl-ink-muted">{{ __('profiling.consent_recorded', ['date' => $student->photo_consent_at->toDateString()]) }}</p>
                @endif
                <form method="POST" action="{{ route('children.photo.store', $student) }}" enctype="multipart/form-data" class="space-y-3">
                    @csrf
                    <x-ui.field name="photo" :label="__('profiling.photo')" type="file" accept="image/jpeg,image/png"
                        :help="__('profiling.photo_help', ['limit' => \App\Support\FileSize::megabytesFromKilobytes(config('kidlink.media.max_upload_kb'))])" required />
                    <label class="flex items-start gap-2 text-sm font-medium text-kl-ink">
                        <input class="kl-focus mt-0.5 size-4 accent-kl-accent" type="checkbox" name="guardian_consent" value="1" required>
                        <span>{{ __('profiling.consent_attestation') }}</span>
                    </label>
                    @error('guardian_consent') <p class="text-sm text-kl-danger">{{ $message }}</p> @enderror
                    <x-ui.button type="submit">{{ __('profiling.photo_upload') }}</x-ui.button>
                </form>
                @if($student->photo_path)
                    <x-ui.confirm :action="route('children.photo.destroy', $student)" method="DELETE"
                        :title="__('profiling.photo_remove')" :trigger="__('profiling.photo_remove')"
                        :verb="__('profiling.photo_remove')" :consequence="__('profiling.photo_remove_confirm')" />
                @endif
            </div>
        </div>
    </x-ui.card>

    <x-ui.card class="space-y-4">
        <x-ui.page-header :title="__('profiling.identifying_information')" :subtitle="$student->name" />
        <form method="POST" action="{{ route('children.update', $student) }}" class="space-y-4">
            @csrf
            @method('PUT')
            @include('profiling.children.fields', ['profile' => ['date_of_birth' => $student->date_of_birth?->toDateString()] + $student->attributesToArray()])
            <label class="flex items-center gap-3 text-sm font-semibold text-kl-ink">
                <input type="hidden" name="color_helper" value="0">
                <input class="kl-focus size-5 accent-kl-accent" type="checkbox" role="switch" name="color_helper" value="1"
                    aria-describedby="color-helper-help" @checked(old('color_helper', $student->color_helper))>
                {{ __('colors.helper') }}
            </label>
            <p id="color-helper-help" class="text-sm text-kl-ink-muted">{{ __('colors.helper_help') }}</p>
            @error('color_helper') <p class="text-sm text-kl-danger">{{ $message }}</p> @enderror
            @if(filled($student->address))
                <p class="text-sm text-kl-ink-muted">{{ __('profiling.legacy_address') }} {{ $student->address }}</p>
            @endif
            <div class="flex flex-wrap gap-2">
                <x-ui.button type="submit">{{ __('profiling.save') }}</x-ui.button>
                <x-ui.button variant="secondary" :href="route('children.show', $student)">{{ __('profiling.cancel') }}</x-ui.button>
            </div>
        </form>
    </x-ui.card>
</div>
@endsection
