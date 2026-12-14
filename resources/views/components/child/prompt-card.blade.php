@props(['label' => null, 'caption' => null])

<section {{ $attributes->class('kl-child-card kl-child-prompt kl-child-tint kl-child-topic-border space-y-4 px-4 py-7 text-center sm:px-8 sm:py-9') }} data-child-prompt-card>
    @isset($label)
        <div class="kl-child-pill bg-kl-surface text-kl-ink">{{ $label }}</div>
    @endisset
    {{ $slot }}
    @isset($caption)
        <p class="text-xl font-bold sm:text-2xl">{{ $caption }}</p>
    @endisset
</section>
