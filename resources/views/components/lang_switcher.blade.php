@props(['segmented' => false])

<form method="POST" action="{{ route('language.switch') }}"
    @class(['inline shrink-0', 'relative' => $segmented])
    @if($segmented) x-data="{ open: false }" @click.outside="open = false"
        @keydown.escape.stop="if (open) { open = false; $refs.languageTrigger.focus(); }" @endif>
    @csrf
    @if($segmented)
        <x-ui.button variant="secondary" size="sm" class="sm:hidden" x-ref="languageTrigger"
            ::aria-expanded="open" aria-controls="portal-language-options" :aria-label="__('common.language')"
            @click="open = !open; if (open) { await $nextTick(); $refs.currentLanguage.focus(); }">
            <x-icon name="language" class="size-5" />
        </x-ui.button>
    @endif
    <div @class(['items-center gap-0.5 border border-kl-border bg-kl-table-head p-0.5',
            'inline-flex rounded-xl' => ! $segmented,
            'absolute right-0 z-30 mt-1 hidden rounded-full shadow-md sm:static sm:mt-0 sm:inline-flex sm:shadow-none' => $segmented])
        role="group" aria-label="{{ __('common.language') }}"
        @if($segmented) id="portal-language-options" :class="{ hidden: !open, 'inline-flex': open }" @endif>
        @unless($segmented)
            <x-icon name="language" class="ml-1.5 size-4 text-kl-ink-muted" />
        @endunless
        @foreach(config('app.supported_locales') as $code => $label)
            @php($active = app()->getLocale() === $code)
            <button type="submit" name="locale" value="{{ $code }}" title="{{ $label }}"
                    aria-current="{{ $active ? 'true' : 'false' }}"
                    @if($active && $segmented) x-ref="currentLanguage" @endif
                    @class(['kl-touch kl-focus px-2 text-xs font-semibold transition',
                        'rounded-full' => $segmented,
                        'rounded-lg' => ! $segmented,
                        'bg-kl-info-container text-kl-on-info-container' => $active && $segmented,
                        'bg-kl-accent text-kl-on-accent' => $active && ! $segmented,
                        'text-kl-ink-muted hover:bg-kl-surface hover:text-kl-ink' => ! $active])>
                {{ strtoupper($code) }}<span class="sr-only"> {{ $label }}</span>
            </button>
        @endforeach
    </div>
</form>
