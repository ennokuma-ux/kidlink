@props(['paginator', 'param', 'url', 'label' => __('design.pager_items')])

{{--
    Page links for a card that reloads on its own (see public/js/dash-partials.js).
    Each link is a real URL, so it still works with JavaScript off, in a new
    tab, or when copied; with JavaScript on, only the card behind it is fetched.
--}}
@php
    $current = $paginator->currentPage();
    $last = $paginator->lastPage();
    $pages = collect([1, $last, $current - 1, $current, $current + 1])
        ->filter(fn ($p) => $p >= 1 && $p <= $last)->unique()->sort()->values();
    $linkAttrs = fn (int $page) => 'href="'.e($paginator->url($page)).'" data-partial-link data-no-loader data-partial-url="'.e($url).'" data-param="'.e($param).'" data-value="'.$page.'"';
    $partialAttrs = fn (int $page) => 'data-partial-link data-no-loader data-partial-url="'.e($url).'" data-param="'.e($param).'" data-value="'.$page.'"';
    $btn = 'kl-touch kl-focus inline-flex items-center justify-center px-3 py-2 rounded-full border border-kl-border-soft text-xs font-semibold text-kl-ink bg-kl-surface hover:bg-kl-info-container';
    $off = 'px-3 py-2 rounded-lg border border-kl-border-soft text-xs text-kl-ink-muted bg-kl-surface-muted';
@endphp

@if($paginator->total() > 0)
<nav class="mt-4 flex flex-wrap items-center justify-between gap-3" aria-label="{{ __('design.item_pages', ['items' => $label]) }}">
    <p class="text-xs text-kl-ink-muted" aria-live="polite">
        {{ __('design.showing_items', ['first' => $paginator->firstItem(), 'last' => $paginator->lastItem(), 'total' => $paginator->total(), 'items' => $label]) }}
    </p>

    @if($paginator->hasPages())
    <div class="flex flex-wrap items-center gap-1.5">
        <x-ui.pager-step direction="prev" :href="$current > 1 ? $paginator->url($current - 1) : null"
            :link-attributes="$current > 1 ? $partialAttrs($current - 1) : ''" />

        @foreach($pages as $i => $p)
            @if($i > 0 && $p - $pages[$i - 1] > 1)
                <span class="px-1 text-xs text-kl-ink-muted" aria-hidden="true">…</span>
            @endif
            @if($p === $current)
                <span class="min-w-9 px-3 py-2 rounded-lg bg-kl-primary text-kl-on-primary text-xs font-bold text-center" aria-current="page">{{ $p }}</span>
            @else
                <a {!! $linkAttrs($p) !!} class="min-w-9 text-center {{ $btn }}" aria-label="{{ __('design.page_link', ['page' => $p]) }}">{{ $p }}</a>
            @endif
        @endforeach

        <x-ui.pager-step direction="next" :href="$current < $last ? $paginator->url($current + 1) : null"
            :link-attributes="$current < $last ? $partialAttrs($current + 1) : ''" />
    </div>
    @endif
</nav>
@endif
