@props(['paginator'])

@if($paginator->hasPages())
    <nav class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-kl-border-soft pt-4" aria-label="{{ __('school_year.pagination.pages') }}" data-kl-pager>
        <x-ui.pager-step direction="prev" :href="$paginator->previousPageUrl()" :label="__('school_year.pagination.previous')" />
        <span class="font-mono text-sm text-kl-ink-muted">{{ __('school_year.pagination.position', ['page' => $paginator->currentPage(), 'last' => method_exists($paginator, 'lastPage') ? $paginator->lastPage() : $paginator->currentPage()]) }}</span>
        <x-ui.pager-step direction="next" :href="$paginator->nextPageUrl()" :label="__('school_year.pagination.next')" />
    </nav>
@endif
