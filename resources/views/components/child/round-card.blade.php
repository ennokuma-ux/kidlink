@props(['total', 'instruction', 'mascot' => null, 'roundId' => 'roundNum', 'totalId' => 'roundTotal', 'progressId' => 'progressFill'])

@php
    $mascot ??= \App\Support\Mascot::forCurrentStudent();
@endphp

<section class="kl-child-card kl-child-round flex flex-wrap items-center gap-3 p-4 sm:flex-nowrap sm:px-5" data-child-round-card>
    <x-mascot :mascot="$mascot" :size="52" circle state="happy" class="kl-child-avatar kl-child-topic-border" aria-hidden="true" />
    <div class="min-w-0 flex-1 basis-40">
        <div class="kl-child-pill kl-child-tint" aria-live="polite">
            @foreach(preg_split('/(:round|:total)/', __('child_game.round_of'), -1, PREG_SPLIT_DELIM_CAPTURE) as $part)
                @if($part === ':round')<span id="{{ $roundId }}">1</span>@elseif($part === ':total')<span id="{{ $totalId }}">{{ $total }}</span>@else{{ $part }}@endif
            @endforeach
        </div>
        <p class="mt-1 text-sm text-kl-ink-muted sm:text-base">{{ __('child_game.mascot_says', ['mascot' => __('mascot.names.'.$mascot), 'instruction' => $instruction]) }}</p>
    </div>
    <progress id="{{ $progressId }}" class="kl-child-progress" value="1" max="{{ $total }}" aria-label="{{ __('child_game.round_progress') }}"></progress>
</section>
