<nav class="px-5 py-3 {{ $position === 'top' ? 'border-b' : 'border-t' }} border-kl-danger-container flex flex-wrap items-center justify-between gap-3" aria-label="{{ __($position === 'top' ? 'analytics.interventions_pages_top' : 'analytics.interventions_pages') }}">
    <p class="text-xs text-kl-ink-muted" aria-live="polite">
        {{ __('design.showing_items', ['first' => $interventions->firstItem(), 'last' => $interventions->lastItem(), 'total' => $interventions->total(), 'items' => __('design.pager_interventions')]) }}
    </p>
    <div class="flex flex-wrap items-center gap-1.5">
        @if($interventions->onFirstPage())
            <span class="px-3 py-2 rounded-lg border border-kl-border-soft text-xs text-kl-ink-muted bg-kl-surface-muted" aria-disabled="true">{{ __('design.previous') }}</span>
        @else
            <a href="{{ $interventions->previousPageUrl() }}" rel="prev" class="kl-touch kl-focus inline-flex items-center justify-center rounded-full border border-kl-border-soft px-3 py-2 text-xs font-semibold text-kl-ink hover:bg-kl-surface">{{ __('design.previous') }}</a>
        @endif

        @foreach($interventions->getUrlRange(1, $interventions->lastPage()) as $page => $url)
            @if($page === $interventions->currentPage())
                <span class="min-w-9 px-3 py-2 rounded-lg bg-kl-primary text-kl-on-primary text-xs font-bold text-center" aria-current="page">{{ $page }}</span>
            @else
                <a href="{{ $url }}" class="kl-touch kl-focus inline-flex items-center justify-center rounded-full border border-kl-border-soft bg-kl-surface px-3 py-2 text-xs font-semibold text-kl-ink hover:bg-kl-info-container" aria-label="{{ __('analytics.interventions_page', ['page' => $page]) }}">{{ $page }}</a>
            @endif
        @endforeach

        @if($interventions->hasMorePages())
            <a href="{{ $interventions->nextPageUrl() }}" rel="next" class="kl-touch kl-focus inline-flex items-center justify-center rounded-full border border-kl-border-soft px-3 py-2 text-xs font-semibold text-kl-ink hover:bg-kl-surface">{{ __('design.next') }}</a>
        @else
            <span class="px-3 py-2 rounded-lg border border-kl-border-soft text-xs text-kl-ink-muted bg-kl-surface-muted" aria-disabled="true">{{ __('design.next') }}</span>
        @endif
    </div>
</nav>
