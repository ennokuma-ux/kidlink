@props(['student'])

<header class="bg-kl-surface" data-child-topbar>
    <div class="mx-auto flex max-w-screen-2xl flex-wrap items-center justify-between gap-x-5 gap-y-2 px-4 py-4 sm:px-8">
        <div class="flex min-w-0 items-center gap-3 sm:gap-5">
            <x-brand-logo size="h-10" />
            @if($student->photo_path && $student->photo_consent_at)
                <x-ui.avatar :student="$student" alt="" class="ring-2 ring-kl-brand-yellow" />
            @else
                <x-ui.avatar :initials="mb_strtoupper(mb_substr($student->first_name, 0, 1).mb_substr($student->last_name, 0, 1))"
                    class="ring-2 ring-kl-brand-yellow" />
            @endif
            <div class="min-w-0">
                <p class="text-xl font-bold sm:text-2xl">{{ __('child_game.greeting', ['name' => $student->first_name]) }}</p>
                <p class="text-sm text-kl-ink-muted">{{ __('child_game.mode_line', ['section' => $student->section_display ?: __('child.no_section')]) }}</p>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            {{ $slot }}
            <form method="POST" action="{{ route('language.switch') }}">
                @csrf
                <div class="inline-flex rounded-full border border-kl-border bg-kl-surface-muted p-0.5" role="group" aria-label="{{ __('common.language') }}">
                    @foreach(config('app.supported_locales') as $code => $language)
                        <button type="submit" name="locale" value="{{ $code }}" title="{{ $language }}"
                            aria-current="{{ app()->getLocale() === $code ? 'true' : 'false' }}"
                            @class(['kl-focus min-h-10 min-w-10 rounded-full px-2 text-xs font-semibold',
                                'bg-kl-surface text-kl-on-accent shadow-sm ring-1 ring-kl-border' => app()->getLocale() === $code,
                                'text-kl-ink-muted hover:bg-kl-surface' => app()->getLocale() !== $code])>
                            {{ strtoupper($code) }}<span class="sr-only"> {{ $language }}</span>
                        </button>
                    @endforeach
                </div>
            </form>
            @if(session('parent_user_id'))
                <x-child.exit-pill :label="__('student.exit_child_mode')" />
            @else
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <x-ui.button type="submit" variant="danger" size="sm">
                        <x-child.exit-icon /> {{ __('student.logout') }}
                    </x-ui.button>
                </form>
            @endif
        </div>
    </div>
    <x-ui.rainbow class="kl-child-rainbow" />
</header>
