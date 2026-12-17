@extends('layouts.app')

@section('title', __('student.home_title'))
@section('body-class', 'kl-child-shell')
@section('child-shell', '1')

@section('content')
<div x-data="{
    stats: @js($homeStats),
    notices: @js($notificationIndicators),
    label: @js(__('notifications.count', ['count' => '{count}'])),
    topic: 'all',
    todayOne: @js(trans_choice('child_game.points_today', 1, ['count' => '{count}'])),
    todayMany: @js(trans_choice('child_game.points_today', 0, ['count' => '{count}'])),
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
    <x-child.topbar :student="$student">
        <x-game-audio :student="$student" />
        <a href="{{ route('notifications.index') }}" data-child-notifications data-unread-count="{{ $notificationIndicators['unread'] }}"
            class="kl-focus relative inline-flex size-12 shrink-0 items-center justify-center rounded-full border-2 border-kl-brand-blue bg-kl-info-container text-kl-on-info-container shadow-sm"
            @if(!$notificationIndicators['unread']) style="display:none" @endif
            x-show="notices.unread > 0" :data-unread-count="notices.unread"
            aria-label="{{ __('notifications.count', ['count' => $notificationIndicators['unread']]) }}" :aria-label="label.replace('{count}', notices.unread)">
            <x-notifications.bell-icon class="size-6" />
            <span aria-hidden="true" class="absolute -right-2 -top-2 rounded-full bg-kl-brand-red px-2 font-black text-kl-ink"
                x-text="notices.unread > 99 ? '99+' : notices.unread">{{ $notificationIndicators['unread'] > 99 ? '99+' : $notificationIndicators['unread'] }}</span>
        </a>
    </x-child.topbar>

    <main class="mx-auto max-w-screen-2xl space-y-6 px-4 py-6 sm:px-8 sm:py-8">
        <section class="kl-child-card kl-child-topic-letters kl-child-tint kl-child-topic-border flex flex-wrap items-center gap-4 p-5 sm:p-6">
            <div class="flex shrink-0 items-center -space-x-2" aria-hidden="true">
                <x-mascot mascot="kido" :size="64" circle class="kl-child-avatar border-kl-brand-blue" />
                <x-mascot mascot="linka" :size="64" circle class="kl-child-avatar border-kl-brand-purple" />
            </div>
            <div class="min-w-0 flex-1 basis-56">
                <h1 class="text-2xl font-bold">{{ __('child_game.pick_game') }}</h1>
                <p id="student-game-instruction" class="mt-1">
                    {{ __('child_game.pick_game_hint', ['section' => $student->section_display]) }}
                </p>
            </div>
            <span class="kl-child-pill border border-kl-brand-yellow bg-kl-surface text-kl-ink sm:text-lg" data-child-points-today>
                <x-icon name="star" class="text-kl-warning" />
                <span x-text="(stats.points_today === 1 ? todayOne : todayMany).replace('{count}', stats.points_today)">{{ trans_choice('child_game.points_today', $homeStats['points_today']) }}</span>
            </span>
            <div id="student-speech-control" hidden>
                <x-ui.button id="student-read-aloud" variant="secondary" size="sm" :aria-label="__('design.read_instruction')"
                    aria-describedby="student-game-instruction" data-read-aloud>
                    <svg aria-hidden="true" class="size-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5 6 9H3v6h3l5 4V5zm4 4a4 4 0 0 1 0 6m3-9a8 8 0 0 1 0 12"/>
                    </svg>
                    {{ __('design.read_aloud') }}
                </x-ui.button>
            </div>
        </section>

        <div role="group" aria-label="{{ __('child_game.categories') }}" class="flex flex-wrap gap-2">
            <button type="button" class="kl-child-filter kl-focus" data-child-category="all" data-count="{{ count($games) }}"
                @click="topic = 'all'" aria-pressed="true" :aria-pressed="topic === 'all'">
                {{ trans_choice('child_game.all_games', count($games)) }}
            </button>
            @foreach($topicCounts as $gameTopic => $count)
                <button type="button" class="kl-child-filter kl-focus" data-child-category="{{ $gameTopic }}" data-count="{{ $count }}"
                    @click="topic = @js($gameTopic)" aria-pressed="false" :aria-pressed="topic === @js($gameTopic)">
                    {{ __('child_game.topic_count', ['topic' => __('child_game.topics.'.$gameTopic), 'count' => $count]) }}
                </button>
            @endforeach
        </div>

        @if($games)
            <ul class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3" data-child-game-grid>
                @foreach($games as $game)
                    <li class="kl-child-card kl-child-game-card kl-child-topic-border kl-child-topic-{{ $game['topic'] }} flex min-w-0 flex-col p-5 text-center sm:p-6"
                        data-child-game="{{ $game['slug'] }}" data-child-topic="{{ $game['topic'] }}"
                        x-show="topic === 'all' || topic === @js($game['topic'])">
                        <div class="flex min-h-7 flex-wrap justify-end gap-2">
                            <span data-game-ribbon="{{ $game['slug'] }}" data-new="{{ in_array($game['slug'], $notificationIndicators['new_games'], true) ? 'true' : 'false' }}"
                                @unless(in_array($game['slug'], $notificationIndicators['new_games'], true)) style="display:none" @endunless
                                x-show="notices.new_games.includes(@js($game['slug']))"
                                class="kl-child-pill bg-kl-info-container text-kl-on-info-container">{{ __('notifications.new_game') }}</span>
                            <span class="kl-child-pill kl-child-tint" data-child-game-level="{{ $game['highestLevel'] }}">
                                {{ $game['highestLevel'] > 0 ? __('child_game.level', ['level' => $game['highestLevel']]) : __('child_game.new') }}
                            </span>
                        </div>
                        <div class="kl-child-tint kl-child-game-art mx-auto mb-4 mt-3 grid size-20 place-items-center rounded-3xl border border-kl-border">
                            <x-game-icon :game="$game" class="size-16" />
                        </div>
                        <h2 id="home-game-{{ $game['slug'] }}" class="text-xl font-bold sm:text-2xl">{{ \App\Games\GameCatalog::childTitle($game) }}</h2>
                        <p class="mb-4 mt-1 flex-1 text-sm text-kl-ink-muted sm:text-base">{{ $game['desc'] }}</p>
                        <x-ui.button :href="route('student.games.'.$game['slug'].'.stage-select')" class="w-full"
                            aria-labelledby="play-game-{{ $game['slug'] }} home-game-{{ $game['slug'] }}">
                            <x-icon name="play-circle" />
                            <span id="play-game-{{ $game['slug'] }}">{{ __('child_game.play_now') }}</span>
                        </x-ui.button>
                    </li>
                @endforeach
            </ul>
            <div class="kl-child-card p-5" x-cloak x-show="topic !== 'all' && !(@js($topicCounts)[topic])">
                <x-ui.empty-state :message="__('design.no_games')" icon="game-controller" />
            </div>
        @else
            <div class="kl-child-card p-5">
                <x-ui.empty-state :message="__('design.no_games')" icon="game-controller">
                    <x-slot:action><p class="text-sm text-kl-ink-muted">{{ __('design.no_games_hint') }}</p></x-slot:action>
                </x-ui.empty-state>
            </div>
        @endif

        @php
            $statLabels = [
                'total_points' => __('student.stat_total_points'),
                'games_played' => __('student.stat_games_played'),
                'streak' => __('student.stat_win_streak'),
                'avg_score' => __('student.stat_avg_score'),
            ];
        @endphp
        <div class="grid grid-cols-2 gap-3 md:grid-cols-4">
            @foreach($statLabels as $key => $label)
                @php($suffix = $key === 'avg_score' ? '%' : '')
                <div class="kl-child-card p-5">
                    <p class="text-sm font-semibold text-kl-ink-muted">{{ $label }}</p>
                    <p class="mt-1 text-2xl font-bold tabular-nums" x-text="stats.{{ $key }} + '{{ $suffix }}'">{{ $homeStats[$key] }}{{ $suffix }}</p>
                </div>
            @endforeach
        </div>

        @if($recentActivity->isNotEmpty())
            <section class="kl-child-card p-5">
                <h2 class="text-xl font-bold">{{ __('student.recent_activity') }}</h2>
                <ul class="mt-2 divide-y divide-kl-border/40">
                    @foreach($recentActivity as $activity)
                        @php($activityGame = \App\Games\GameCatalog::game($activity->game_type))
                        <li class="flex items-center gap-3 py-3">
                            <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-xl bg-kl-surface-muted text-xl text-kl-primary">
                                <x-icon :name="$activityGame['icon'] ?? 'game-controller'" />
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="font-semibold">
                                    {{ $activityGame ? \App\Games\GameCatalog::childTitle($activityGame) : __('design.unknown_game') }}
                                    &middot; {{ __('child_game.level', ['level' => $activity->level]) }}
                                </p>
                                <p class="text-sm text-kl-ink-muted">{{ $activity->created_at->diffForHumans() }}</p>
                            </div>
                            <span class="text-sm font-bold text-kl-success">+{{ $activity->points_earned }} {{ __('student.pts') }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        <div class="kl-child-card p-5">
            <h2 class="text-xl font-bold">{{ $student->name }}</h2>
            <p class="mt-1 text-sm text-kl-ink-muted">{{ __('student.age') }} {{ $student->age }} {{ __('student.years_word') }} | {{ __('student.class_label') }} {{ $student->class_name ? $student->section_display : __('design.not_available') }} | {{ __('student.hand_label') }} {{ $student->handLabel() }}</p>
        </div>
    </main>
</div>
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
