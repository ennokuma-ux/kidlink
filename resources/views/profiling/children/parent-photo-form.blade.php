<x-ui.card class="space-y-4">
    <x-ui.page-header :title="__('profiling.photo')" />
    @if($pendingPhoto)
        <x-ui.alert variant="info">{{ __('photo_reviews.waiting') }}</x-ui.alert>
    @else
        <form method="POST" action="{{ route('parent.children.photo.store', $student) }}" enctype="multipart/form-data" class="space-y-3">
            @csrf
            <x-ui.field name="photo" :label="__('profiling.photo')" type="file" accept="image/jpeg,image/png"
                :help="__('profiling.photo_help', ['limit' => \App\Support\FileSize::megabytesFromKilobytes(config('kidlink.media.max_upload_kb'))])" required />
            <label class="flex items-start gap-2 text-sm font-medium text-kl-ink">
                <input class="kl-focus mt-0.5 size-4 accent-kl-accent" type="checkbox" name="guardian_consent" value="1" required>
                <span>{{ __('photo_reviews.consent') }}</span>
            </label>
            @error('guardian_consent') <p class="text-sm text-kl-danger">{{ $message }}</p> @enderror
            <x-ui.button type="submit">{{ __('photo_reviews.submit') }}</x-ui.button>
        </form>
    @endif
</x-ui.card>
