@extends('layouts.teacher')

@section('title', __('game_assignments.title'))
@section('page-title', __('game_assignments.title'))
@section('page-subtitle', __('game_assignments.subtitle'))
@section('inline-feedback', '1')

@section('content')
@php
    $mode = session('assignment_mode') ?? (request()->has('individual') ? 'individual' : (old('class_name') !== null ? 'class' : null));
    $selectedClass = (string) old('class_name', session('assignment_class') ?? ($classNames->count() === 1 ? $classNames->first() : ''));
    $savedChild = session('assignment_student');
    $savedHere = session('assignment_mode') !== null;
@endphp
<div class="space-y-7">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <x-ui.badge variant="violet">{{ trans_choice('cdw.active_games', count($activeGames)) }}</x-ui.badge>
        <x-ui.button href="#game-assignment-editor">
            <x-icon name="game-controller" class="size-5" />{{ __('game_assignments.assign') }}
        </x-ui.button>
    </div>

    <section class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3" aria-label="{{ __('cdw.active_assignments') }}">
        @forelse($activeGames as $game)
            @php
                $topicTint = match ($game['topic']) {
                    'letters' => 'bg-kl-topic-letters',
                    'numbers' => 'bg-kl-topic-numbers',
                    'colors' => 'bg-kl-topic-colors',
                    'shapes' => 'bg-kl-topic-shapes',
                    'animals' => 'bg-kl-topic-animals',
                    default => 'bg-kl-accent',
                };
            @endphp
            <x-ui.card class="flex flex-col justify-between gap-4">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h2 class="text-lg font-semibold">{{ $game['name'] }}</h2>
                        <p class="text-sm text-kl-ink-muted">{{ __('eccd_terms.topics.'.$game['topic']) }}</p>
                        @include('teacher.partials.game-assignment-stats')
                    </div>
                    <x-game-icon :game="$game" :class="$topicTint.' size-12 shrink-0 rounded-full p-1.5'" />
                </div>
                @if($game['average'] !== null)
                    <x-ui.progress :value="$game['average']" :label="__('eccd_terms.accuracy')" :color="$game['topic']" />
                @endif
            </x-ui.card>
        @empty
            <x-ui.card class="sm:col-span-2 lg:col-span-3"><x-ui.empty-state :message="__('cdw.no_active_games')" /></x-ui.card>
        @endforelse
    </section>

    @if(session('success') && ! $savedHere)
        <x-ui.alert variant="success" dismissible>{{ session('success') }}</x-ui.alert>
    @endif
    @if($errors->any())
        <x-ui.alert variant="danger">{{ __('game_assignments.error') }}</x-ui.alert>
    @endif

    <section id="game-assignment-editor" tabindex="-1" class="rounded-3xl border border-kl-border-soft bg-kl-surface p-4 sm:p-7">
        <h2 class="text-lg font-bold text-kl-ink">{{ __('game_assignments.assignment_type') }}</h2>
        <p class="mt-1 text-sm text-kl-ink-muted">{{ __('game_assignments.assignment_help') }}</p>
        <div class="mt-4 grid gap-3 sm:grid-cols-2">
            <button type="button" data-assignment-mode="class" aria-pressed="{{ $mode === 'class' ? 'true' : 'false' }}" class="kl-touch flex items-start gap-3 rounded-2xl border border-kl-border-soft p-4 text-left hover:bg-kl-surface-muted aria-pressed:border-kl-focus aria-pressed:bg-kl-accent">
                <span class="rounded-lg bg-kl-warning-container p-2 text-kl-on-warning-container"><x-icon name="add-circle" class="h-5 w-5" /></span>
                <span><span class="block font-bold text-kl-ink">{{ __('game_assignments.assign_class') }}</span><span class="mt-1 block text-sm text-kl-ink-muted">{{ __('game_assignments.assign_class_help') }}</span></span>
            </button>
            <button type="button" data-assignment-mode="individual" aria-pressed="{{ $mode === 'individual' ? 'true' : 'false' }}" class="kl-touch flex items-start gap-3 rounded-2xl border border-kl-border-soft p-4 text-left hover:bg-kl-surface-muted aria-pressed:border-kl-focus aria-pressed:bg-kl-accent">
                <span class="rounded-lg bg-kl-accent p-2 text-kl-on-accent"><x-icon name="person" class="h-5 w-5" /></span>
                <span><span class="block font-bold text-kl-ink">{{ __('game_assignments.assign_individual') }}</span><span class="mt-1 block text-sm text-kl-ink-muted">{{ __('game_assignments.assign_individual_help') }}</span></span>
            </button>
        </div>
    </section>

    <section id="classAssignmentSection" data-assignment-section="class" class="{{ $mode === 'class' ? '' : 'hidden' }} scroll-mt-4 rounded-3xl border border-kl-border-soft bg-kl-surface p-4 sm:p-7">
        <div class="mb-5 flex flex-wrap items-end justify-between gap-3">
            <div><h2 class="text-xl font-bold text-kl-ink">{{ __('game_assignments.whole_class') }}</h2><p class="mt-1 text-sm text-kl-ink-muted">{{ __('game_assignments.whole_class_help') }}</p></div>
        </div>
        @if(session('success') && session('assignment_mode') === 'class')
            <x-ui.alert variant="success" dismissible class="mb-5" data-assignment-saved>{{ session('success') }}</x-ui.alert>
        @endif
        @if($classNames->isEmpty())
            <p class="rounded-xl bg-kl-surface-muted p-4 text-sm text-kl-ink-muted">{{ __('game_assignments.no_classes') }}</p>
        @else
        <form method="POST" action="{{ route('teacher.game-assignments.class.update') }}" class="space-y-5">
            @csrf @method('PUT')
            <div class="max-w-md"><label for="class_name" class="mb-1 block text-sm font-semibold text-kl-ink">{{ __('game_assignments.class') }}</label><select id="class_name" name="class_name" required data-class-games="{{ json_encode($classGames) }}" class="kl-touch w-full rounded-xl border-kl-border focus:border-kl-focus focus:ring-kl-focus"><option value="">{{ __('game_assignments.choose_class') }}</option>@foreach($classNames as $className)<option value="{{ $className }}" @selected($selectedClass === $className)>{{ $sections->firstWhere('name', $className)?->display_name ?? \App\Models\Student::sectionLabel($className) }}</option>@endforeach</select></div>
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">@foreach($games as $game)
                <label class="kl-touch flex cursor-pointer items-start gap-3 rounded-2xl border border-kl-border-soft p-3 transition hover:border-kl-focus hover:bg-kl-warning-container/40"><input type="checkbox" name="games[]" value="{{ $game['slug'] }}" data-class-game @checked(in_array($game['slug'], $classGames[$selectedClass] ?? [], true)) class="mt-1 rounded border-kl-border text-kl-primary focus:ring-kl-focus"><span><span class="block font-bold text-kl-ink">{{ $game['name'] }}</span><span class="mt-0.5 block text-xs text-kl-ink-muted">{{ $game['desc'] }}</span></span></label>
            @endforeach</div>
            <x-ui.button type="submit">{{ __('game_assignments.save_class') }}</x-ui.button>
            <p class="text-xs text-kl-ink-muted">{{ __('game_assignments.save_class_help') }}</p>
        </form>
        @endif
    </section>

    <section id="individualAssignmentSection" data-assignment-section="individual" class="{{ $mode === 'individual' ? '' : 'hidden' }} space-y-4 rounded-3xl border border-kl-border-soft bg-kl-surface p-4 sm:p-7">
        <div><h2 class="text-xl font-bold text-kl-ink">{{ __('game_assignments.assign_individual') }}</h2><p class="mt-1 text-sm text-kl-ink-muted">{{ __('game_assignments.individual_help') }}</p></div>
        @if($students->total() > 0 || $search !== '' || $section !== '')
            <form method="GET" action="{{ route('teacher.game-assignments.index') }}" id="gameAssignmentFilters" class="grid max-w-3xl gap-3 sm:grid-cols-[minmax(0,1fr)_16rem]">
                <input type="hidden" name="individual" value="1">
                <div class="relative">
                    <label for="gameAssignmentStudentSearch" class="mb-1 block text-sm font-semibold text-kl-ink">{{ __('game_assignments.search') }}</label>
                    <span class="pointer-events-none absolute bottom-0 inset-y-auto flex h-[46px] items-center pl-4 text-kl-ink-muted"><x-icon name="search" class="h-5 w-5" /></span>
                    <input id="gameAssignmentStudentSearch" name="search" value="{{ $search }}" type="search" placeholder="{{ __('game_assignments.search_placeholder') }}" autocomplete="off" class="kl-touch w-full rounded-xl border border-kl-border bg-kl-surface py-3 pl-11 pr-4 text-sm text-kl-ink shadow-sm focus:border-kl-focus focus:outline-none focus:ring-2 focus:ring-kl-focus">
                </div>
                <x-records.filters :sections="$sections" :section-field="$sections->isNotEmpty()" />
                @if($sections->isEmpty())
                <div>
                    <label for="gameAssignmentSectionFilter" class="mb-1 block text-sm font-semibold text-kl-ink">{{ __('game_assignments.filter_section') }}</label>
                    <select id="gameAssignmentSectionFilter" name="section" class="kl-touch w-full rounded-xl border border-kl-border bg-kl-surface px-3 py-3 text-sm text-kl-ink shadow-sm focus:border-kl-focus focus:outline-none focus:ring-2 focus:ring-kl-focus">
                        <option value="">{{ __('game_assignments.all_sections') }}</option>
                        @foreach($classNames as $className)
                            <option value="{{ $className }}" @selected($section === $className)>{{ $sections->firstWhere('name', $className)?->display_name ?? \App\Models\Student::sectionLabel($className) }}</option>
                        @endforeach
                        <option value="__unassigned" @selected($section === '__unassigned')>{{ __('game_assignments.unassigned') }}</option>
                    </select>
                </div>
                @endif
                <x-ui.filter-actions :reset="route('teacher.game-assignments.index')" />
                <p class="text-xs text-kl-ink-muted sm:col-span-2">{{ __('games_progress.showing_students', ['count' => $students->count(), 'total' => $students->total()]) }}</p>
            </form>
        @endif
        <div id="gameAssignmentStudentList" class="space-y-3">
        @forelse($students as $student)
            @php
                $directSlugs = ($directAssignments[$student->id] ?? collect())->pluck('game_slug')->all();
                $classSlugs = ($classAssignments[$student->class_name] ?? collect())->pluck('game_slug')->all();
            @endphp
            <details id="child-games-{{ $student->id }}" class="group scroll-mt-4 rounded-2xl border border-kl-border-soft bg-kl-surface shadow-sm" {{ ($savedChild === null ? $loop->first : (int) $savedChild === $student->id) ? 'open' : '' }}>
                <summary class="kl-touch flex cursor-pointer list-none flex-wrap items-center justify-between gap-3 p-4 sm:p-5"><span><span class="block font-bold text-kl-ink">{{ $student->name }}</span><span class="mt-1 block text-xs text-kl-ink-muted"><x-records.label :token="$student->section_token">{{ $student->section_display }}</x-records.label> &middot; {{ trans_choice('game_assignments.available', count(array_unique(array_merge($directSlugs, $classSlugs)))) }}</span></span><span class="rounded-full bg-kl-warning-container px-3 py-1 text-xs font-bold text-kl-on-warning-container group-open:hidden">{{ __('game_assignments.edit') }}</span><span class="hidden rounded-full bg-kl-surface-muted px-3 py-1 text-xs font-bold text-kl-ink-muted group-open:inline">{{ __('game_assignments.close') }}</span></summary>
                <div class="border-t border-kl-border-soft p-4 sm:p-5">
                    <form method="POST" action="{{ route('teacher.game-assignments.student.update', $student) }}" class="space-y-4">
                        @csrf @method('PUT')
                        @if(session('success') && $savedChild !== null && (int) $savedChild === $student->id)
                            <x-ui.alert variant="success" dismissible data-assignment-saved>{{ session('success') }}</x-ui.alert>
                        @endif
                        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">@foreach($games as $game)
                            <label class="kl-touch flex cursor-pointer items-start gap-3 rounded-2xl border border-kl-border-soft p-3 transition hover:border-kl-focus hover:bg-kl-warning-container/40"><input type="checkbox" name="games[]" value="{{ $game['slug'] }}" @checked(in_array($game['slug'], $directSlugs, true)) class="mt-1 rounded border-kl-border text-kl-primary focus:ring-kl-focus"><span><span class="block font-bold text-kl-ink">{{ $game['name'] }}</span><span class="mt-0.5 block text-xs text-kl-ink-muted">{{ in_array($game['slug'], $classSlugs, true) ? __('game_assignments.class_assignment') : $game['desc'] }}</span>
                                <x-game-current-level :game="$game['slug']" :level="$gameProgress[$student->id][$game['slug']]['level'] ?? 0" />
                            </span></label>
                        @endforeach</div>
                        <x-ui.button type="submit">{{ __('game_assignments.save_student') }}</x-ui.button>
                        <p class="text-xs text-kl-ink-muted">{{ __('game_assignments.save_student_help') }}</p>
                    </form>
                </div>
            </details>
        @empty
            <div class="rounded-xl border border-dashed border-kl-border bg-kl-surface p-6 text-sm text-kl-ink-muted">{{ $search !== '' || $section !== '' ? __('games_progress.no_students') : __('game_assignments.no_learners') }}</div>
        @endforelse
        </div>
        {{ $students->appends(['individual' => 1])->links() }}
    </section>
</div>
<script>
// Toggles assignment forms and submits the section filter.
document.addEventListener('DOMContentLoaded', () => {
    const modeButtons = [...document.querySelectorAll('[data-assignment-mode]')];
    const assignmentSections = [...document.querySelectorAll('[data-assignment-section]')];
    // Opens the chosen assignment form and updates the controls.
    const setAssignmentMode = mode => {
        assignmentSections.forEach(section => section.classList.toggle('hidden', section.dataset.assignmentSection !== mode));
        modeButtons.forEach(button => {
            const selected = button.dataset.assignmentMode === mode;
            button.setAttribute('aria-pressed', String(selected));
        });
    };
    modeButtons.forEach(button => button.addEventListener('click', () => setAssignmentMode(button.dataset.assignmentMode)));

    const classSelect = document.getElementById('class_name');
    const classBoxes = [...document.querySelectorAll('[data-class-game]')];
    const classGames = classSelect ? JSON.parse(classSelect.dataset.classGames || '{}') : {};
    // Ticks the games the chosen class already has so saving keeps them unless unticked.
    const showClassGames = () => classBoxes.forEach(box => { box.checked = (classGames[classSelect.value] || []).includes(box.value); });
    if (classSelect) classSelect.addEventListener('change', showClassGames);

    const filters = document.getElementById('gameAssignmentFilters');
    const section = document.getElementById('gameAssignmentSectionFilter');
    if (filters && section) section.addEventListener('change', () => filters.requestSubmit());
});
</script>
@endsection
