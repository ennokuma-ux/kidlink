@props(['token'])

<span {{ $attributes->class('kl-record-label') }} data-color-token="{{ $token }}" style="--kl-record-color: var(--kl-{{ $token }});">
    {{ $slot }}
</span>
