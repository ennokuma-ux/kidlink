@props(['status', 'name', 'current'])

<label class="min-w-0 cursor-pointer">
    <input {{ $attributes->class('peer sr-only') }} type="radio" name="{{ $name }}" value="{{ $status->value }}" @checked($current === $status->value)>
    <span class="kl-attendance-choice {{ $status->appearance() }} kl-touch flex items-center justify-center gap-1.5 rounded-full border border-current px-2 text-center text-sm font-semibold peer-focus-visible:ring-2 peer-focus-visible:ring-kl-focus">
        <x-icon :name="$status->icon()" class="size-5 shrink-0" />
        {{ $status->label() }}
    </span>
</label>
