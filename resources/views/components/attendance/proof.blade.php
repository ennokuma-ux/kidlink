@props(['url'])

<a href="{{ $url }}" class="kl-focus inline-block rounded-lg border border-kl-border/40 bg-kl-surface p-1">
    <img src="{{ $url }}" alt="{{ __('attendance.proof') }}" class="h-16 w-24 rounded object-contain" loading="lazy">
</a>
