@props(['message', 'icon' => 'lightbulb', 'mascot' => false])

<div {{ $attributes->class('flex flex-col items-center gap-3 px-4 py-8 text-center text-kl-ink') }}>
    @if($mascot)
        <x-mascot aria-hidden="true" :size="96" />
    @elseif($icon)
        <span class="inline-grid size-12 place-items-center rounded-full bg-kl-info-container text-xl text-kl-on-info-container"><x-icon :name="$icon" /></span>
    @endif
    <p class="max-w-prose font-semibold">{{ $message }}</p>
    @isset($action)
        {{ $action }}
    @endisset
</div>
