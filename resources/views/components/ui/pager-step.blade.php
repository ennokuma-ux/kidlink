@props(['href' => null, 'direction' => 'next', 'label' => null, 'linkAttributes' => ''])

@php
    $text = $label ?? __($direction === 'prev' ? 'design.previous' : 'design.next');
    $shape = 'kl-touch kl-focus inline-flex min-w-28 items-center justify-center gap-1.5 rounded-full border px-4 py-2 text-sm font-semibold';
@endphp

@if($href)
    <a href="{{ $href }}" rel="{{ $direction }}" {!! $linkAttributes !!} data-pager-step="{{ $direction }}"
        {{ $attributes->class([$shape, 'border-kl-border bg-kl-surface text-kl-primary transition hover:bg-kl-surface-muted']) }}>
        @if($direction === 'prev')<x-icon name="chevron-back" class="size-4" />@endif
        <span>{{ $text }}</span>
        @if($direction !== 'prev')<x-icon name="chevron-forward" class="size-4" />@endif
    </a>
@else
    <span aria-disabled="true" data-pager-step="{{ $direction }}"
        {{ $attributes->class([$shape, 'border-kl-border-soft bg-kl-surface-muted text-kl-ink-muted']) }}>
        @if($direction === 'prev')<x-icon name="chevron-back" class="size-4" />@endif
        <span>{{ $text }}</span>
        @if($direction !== 'prev')<x-icon name="chevron-forward" class="size-4" />@endif
    </span>
@endif
