<div class="grid gap-3 md:grid-cols-3">
    @forelse($terms as $term)
        @php($status = $term->statusOn(today()))
        <x-ui.tile :title="$term->label()" :variant="$status->variant()">
            <p class="mt-1 font-mono text-sm">{{ __('school_year.dates', ['start' => $term->starts_on->toDateString(), 'end' => $term->ends_on->toDateString()]) }}</p>
            <x-ui.badge :variant="$status->variant()" class="mt-2">{{ __('admin_revision.term_'.$status->value) }}</x-ui.badge>
        </x-ui.tile>
    @empty
        <p class="text-sm text-kl-ink-muted">{{ __('design.not_available') }}</p>
    @endforelse
</div>
