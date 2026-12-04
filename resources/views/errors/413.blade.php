<x-error-layout
    :title="__('errors.http_413_title')"
    :tag="__('errors.http_413_tag')"
    :heading="__('errors.http_413_heading')"
    homeClass="btn-quiet">
    <p>{{ __('errors.http_413_message', ['limit' => \App\Support\FileSize::megabytesFromKilobytes(config('kidlink.media.max_upload_kb'))]) }}</p>

    <x-slot name="actions">
        <a class="btn btn-primary" href="{{ url()->previous() }}">{{ __('errors.http_413_back') }}</a>
    </x-slot>
</x-error-layout>
