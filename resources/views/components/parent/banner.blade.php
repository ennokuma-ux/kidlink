@props(['title', 'variant' => 'info'])

@php
    $appearance = match ($variant) {
        'warning' => '!border-kl-brand-yellow !bg-kl-warning-container !text-kl-on-warning-container',
        'violet' => '!bg-kl-violet-container !text-kl-on-violet-container',
        default => '!bg-kl-info-container !text-kl-on-info-container',
    };
@endphp

<x-ui.card :attributes="$attributes->class($appearance)">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="flex min-w-0 items-center gap-4">
            {{ $avatar ?? '' }}
            <div class="min-w-0 space-y-1">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="break-words text-xl font-semibold tracking-tight sm:text-2xl">{{ $title }}</h2>
                    {{ $status ?? '' }}
                </div>
                @if($slot->isNotEmpty())
                    <div class="break-words text-sm sm:text-base">{{ $slot }}</div>
                @endif
            </div>
        </div>
        {{ $action ?? '' }}
    </div>
</x-ui.card>
