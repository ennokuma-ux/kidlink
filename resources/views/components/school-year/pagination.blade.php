@props(['paginator'])

@if($paginator->hasPages())
    <nav class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-kl-border-soft pt-4" aria-label="{{ __('school_year.pagination.pages') }}">
        <span class="font-mono text-sm text-kl-ink-muted">{{ __('school_year.pagination.position', ['page' => $paginator->currentPage(), 'last' => $paginator->lastPage()]) }}</span>
        <div class="flex gap-2">
            @if($paginator->previousPageUrl())
                <x-ui.button size="sm" variant="secondary" :href="$paginator->previousPageUrl()" rel="prev">{{ __('school_year.pagination.previous') }}</x-ui.button>
            @endif
            @if($paginator->nextPageUrl())
                <x-ui.button size="sm" variant="secondary" :href="$paginator->nextPageUrl()" rel="next">{{ __('school_year.pagination.next') }}</x-ui.button>
            @endif
        </div>
    </nav>
@endif
