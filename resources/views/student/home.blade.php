@extends('layouts.app')

@section('title', __('student.home_title'))
@section('theme-color', config('kidlink.theme.child.primary'))
@section('body-class', 'theme-child bg-kl-surface-muted text-kl-ink')

@section('content')
@php
    $homeStats = ['total_points' => $totalPoints, 'games_played' => $totalGames, 'streak' => $streak, 'avg_score' => $avgScore];
@endphp
<main class="mx-auto min-h-screen max-w-6xl space-y-6 px-4 py-5 sm:px-6" x-data="{
    stats: @js($homeStats),
    notices: @js($notificationIndicators),
    label: @js(__('notifications.count', ['count' => '{count}'])),
    timer: null,
    pending: false,
    // Refreshes stats and notification indicators in the same request.
    async refresh() {
        if (document.hidden || this.pending) return;
        this.pending = true;
        try {
            const response = await fetch(@js(route('student.stats')), { headers: { Accept: 'application/json' } });
            if (response.ok) {
                this.stats = await response.json();
                this.notices = this.stats.notifications;
            }
        } catch {
            return;
        } finally {
            this.pending = false;
        }
    },
    // Uses the existing child home refresh interval.
    init() {
        this.timer = setInterval(() => this.refresh(), @js(config('kidlink.ui.student_home_refresh_ms')));
    },
    // Releases the child home timer when the page is removed.
    destroy() {
        clearInterval(this.timer);
    }
}" @focus.window="refresh()" @visibilitychange.document="refresh()">
    <header class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-2xl font-extrabold text-kl-primary">KidLink</p>
        <x-game-audio :student="$student" />
        <a href="{{ route('notifications.index') }}" data-child-notifications data-unread-count="{{ $notificationIndicators['unread'] }}"
            class="kl-focus relative inline-flex size-16 shrink-0 items-center justify-center rounded-2xl bg-kl-primary text-kl-on-primary"
            @if(!$notificationIndicators['unread']) style="display:none" @endif
            x-show="notices.unread > 0" :data-unread-count="notices.unread"
            aria-label="{{ __('notifications.count', ['count' => $notificationIndicators['unread']]) }}" :aria-label="label.replace('{count}', notices.unread)">
            <x-notifications.bell-icon class="size-9" />
            <span aria-hidden="true" class="absolute -right-2 -top-2 rounded-full bg-kl-accent px-2 text-xl font-black text-kl-on-accent"
                x-text="notices.unread > 99 ? '99+' : notices.unread">{{ $notificationIndicators['unread'] > 99 ? '99+' : $notificationIndicators['unread'] }}</span>
        </a>
        @if(session('parent_user_id'))
            <x-ui.button :href="route('child-mode.exit-form')" variant="secondary" size="sm">
                {{ __('student.exit_child_mode') }}
            </x-ui.button>
        @endif
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <x-ui.button type="submit" variant="secondary" size="sm">
                <svg aria-hidden="true" class="size-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                </svg>
                {{ __('student.logout') }}
            </x-ui.button>
        </form>
    </header>

    <x-ui.card class="flex flex-wrap items-center gap-4 border-kl-primary/35">
        <x-mascot :mascot="\App\Support\Mascot::forSex($student->sex)" :size="80" state="happy" aria-hidden="true" />
        <div class="min-w-0 flex-1 basis-40">
            <h1 class="text-3xl font-extrabold text-kl-ink" style="font-family: 'Fredoka One', cursive;">{{ __('student.my_games') }}</h1>
            <p id="student-game-instruction" class="mt-1 text-lg text-kl-ink-muted">
                {{ $games ? __('design.choose_game') : __('design.no_games_hint') }}
            </p>
        </div>
        <div id="student-speech-control" hidden>
            <x-ui.button id="student-read-aloud" variant="secondary" :aria-label="__('design.read_instruction')"
                aria-describedby="student-game-instruction" data-read-aloud>
                <svg aria-hidden="true" class="size-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5 6 9H3v6h3l5 4V5zm4 4a4 4 0 0 1 0 6m3-9a8 8 0 0 1 0 12"/>
                </svg>
                {{ __('design.read_aloud') }}
            </x-ui.button>
        </div>
    </x-ui.card>

    @if($games)
        <ul class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($games as $game)
                @php
                    $gameName = __('tutorial_stage.games.'.$game['slug'].'.name');
                @endphp
                <li class="min-w-0">
                    <a href="{{ route('student.games.' . $game['slug'] . '.stage-select') }}"
                        class="kl-touch kl-focus group flex h-full flex-col rounded-2xl border border-kl-border/60 bg-kl-surface text-kl-ink shadow-sm transition hover:shadow-md"
                        aria-labelledby="home-game-{{ $game['slug'] }}">
                        <div class="relative flex h-28 shrink-0 items-center justify-center rounded-t-2xl text-5xl"
                            style="background-color: rgb(var(--kl-topic-{{ $game['topic'] }}));">
                            <x-icon :name="$game['icon']" />
                            <span data-game-ribbon="{{ $game['slug'] }}" data-new="{{ in_array($game['slug'], $notificationIndicators['new_games'], true) ? 'true' : 'false' }}"
                                @unless(in_array($game['slug'], $notificationIndicators['new_games'], true)) style="display:none" @endunless
                                x-show="notices.new_games.includes(@js($game['slug']))"
                                class="absolute right-2 top-2 rounded-lg bg-kl-accent px-2 py-1 text-base font-extrabold text-kl-on-accent">{{ __('notifications.new_game') }}</span>
                        </div>
                        <div class="flex flex-1 flex-col gap-3 p-4">
                            <div>
                                <h2 id="home-game-{{ $game['slug'] }}" class="text-xl font-bold">{{ $gameName }}</h2>
                                <p class="mt-1 text-sm text-kl-ink-muted">{{ __('tutorial_stage.games.'.$game['slug'].'.goal') }}</p>
                            </div>
                            <p class="text-sm font-semibold text-kl-ink-muted">
                                @if($game['played'] > 0)
                                    {{ __('student.level') }} {{ $game['highestLevel'] }} &middot; {{ number_format($game['points']) }} {{ __('student.pts') }}

                                @endif
                            </p>
                            <span class="kl-touch mt-auto inline-flex items-center justify-center gap-2 rounded-xl bg-kl-primary px-3 text-lg font-bold text-kl-on-primary group-hover:brightness-110">
                                <x-icon name="game-controller" />
                                {{ $game['played'] > 0 ? __('student.continue') : __('student.play') }}
                            </span>
                        </div>
                    </a>
                </li>
            @endforeach
        </ul>
    @else
        <x-ui.card>
            <x-ui.empty-state :message="__('design.no_games')" icon="game-controller" />
        </x-ui.card>
    @endif

    <x-ui.card>
        <h2 class="text-xl font-bold">{{ $student->first_name }} {{ $student->last_name }}</h2>
        <p class="mt-1 text-sm text-kl-ink-muted">{{ __('student.age') }} {{ $student->age }} {{ __('student.years_word') }} | {{ __('student.class_label') }} {{ $student->class_name ?? __('design.not_available') }} | {{ __('student.hand_label') }} {{ $student->handLabel() }}</p>
    </x-ui.card>

    @php
        $statLabels = [
            'total_points' => __('student.stat_total_points'),
            'games_played' => __('student.stat_games_played'),
            'streak' => __('student.stat_win_streak'),
            'avg_score' => __('student.stat_avg_score'),
        ];
    @endphp
    <div class="grid grid-cols-2 gap-3 md:grid-cols-4">
        @foreach($homeStats as $key => $value)
            @php
                $suffix = $key === 'avg_score' ? '%' : '';
            @endphp
            <x-ui.card>
                <p class="text-sm font-semibold text-kl-ink-muted">{{ $statLabels[$key] }}</p>
                <p class="mt-1 text-2xl font-bold tabular-nums" x-text="stats.{{ $key }} + '{{ $suffix }}'">{{ $value }}{{ $suffix }}</p>
            </x-ui.card>
        @endforeach
    </div>

    @if($recentActivity->isNotEmpty())
        <x-ui.card>
            <h2 class="text-xl font-bold">{{ __('student.recent_activity') }}</h2>
            <ul class="mt-2 divide-y divide-kl-border/40">
                @foreach($recentActivity as $activity)
                    @php
                        $activityGame = \App\Games\GameCatalog::game($activity->game_type);
                    @endphp
                    <li class="flex items-center gap-3 py-3">
                        <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-xl bg-kl-surface-muted text-xl text-kl-primary">
                            <x-icon :name="$activityGame['icon'] ?? 'game-controller'" />
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="font-semibold">
                                {{ $activityGame ? __('tutorial_stage.games.'.$activityGame['slug'].'.name') : __('design.unknown_game') }}
                                &middot; {{ __('student.level') }} {{ $activity->level }}
                            </p>
                            <p class="text-sm text-kl-ink-muted">{{ $activity->created_at->diffForHumans() }}</p>
                        </div>
                        <span class="text-sm font-bold text-kl-success">+{{ $activity->points_earned }} {{ __('student.pts') }}</span>
                    </li>
                @endforeach
            </ul>
        </x-ui.card>
    @endif
</main>
@endsection

@push('scripts')
<script>
    if (window.speechSynthesis && 'SpeechSynthesisUtterance' in window) {
        document.getElementById('student-speech-control').hidden = false;
        const instructionButton = document.getElementById('student-read-aloud');

        // Reads the visible instruction in the page language on demand.
        instructionButton.addEventListener('click', function () {
            const instruction = document.getElementById('student-game-instruction');
            const utterance = new SpeechSynthesisUtterance(instruction.textContent.trim());
            utterance.lang = document.documentElement.lang;
            window.speechSynthesis.cancel();
            window.speechSynthesis.speak(utterance);
        });
    }
</script>
@endpush
