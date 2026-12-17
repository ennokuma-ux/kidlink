@props(['route', 'students', 'sections' => [], 'paged' => false, 'total' => null, 'placements' => [], 'sectionCounts' => []])

@php
    $studentList = collect($paged ? $students->items() : $students)->map(
        // Prepares only the students on the current page for the scope selector.
        fn ($student) => [
        'id' => $student->id,
        'name' => $student->name,
        'section' => $student->section_display,
        'url' => route($route, ['student' => $student->id]),
    ])->values();
@endphp

<div class="max-w-5xl mx-auto" x-data="{ pane: @js($paged && request()->hasAny(['q', 'page', 'age_group']) ? 'individual' : null), search: '', students: @js($studentList),
        get filtered() { const q = this.search.trim().toLowerCase(); return q ? this.students.filter(s => (s.name + ' ' + s.section).toLowerCase().includes(q)) : this.students; } }">
    <div class="text-center mb-8">
        <h2 class="text-2xl font-bold text-kl-ink">{{ __('analytics.scope_title') }}</h2>
        <p class="text-kl-ink-muted mt-1">{{ __('analytics.scope_subtitle') }}</p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 md:gap-6">
        {{-- All --}}
        <a href="{{ route($route, ['scope' => 'all']) }}"
           class="group rounded-3xl border border-kl-border-soft bg-kl-surface border hover:border-kl-primary hover:shadow-md transition p-6 text-left">
            <div class="w-12 h-12 rounded-xl bg-kl-warning-container text-kl-primary flex items-center justify-center mb-4">
                <x-icon name="people" class="w-6 h-6" />
            </div>
            <h3 class="text-lg font-bold text-kl-ink">{{ __('analytics.scope_all_title') }}</h3>
            <p class="text-sm text-kl-ink-muted mt-1">{{ __('analytics.scope_all_text') }}</p>
            <p class="text-xs font-semibold text-kl-primary mt-4">{{ __('analytics.scope_students_count', ['count' => ($total ?? $studentList->count())]) }} &rarr;</p>
        </a>

        {{-- Sections --}}
        <button type="button" @click="pane = pane === 'section' ? null : 'section'"
                class="rounded-3xl border border-kl-border-soft bg-kl-surface hover:border-kl-primary hover:shadow-md transition p-6 text-left"
                :class="pane === 'section' ? 'border-kl-primary' : 'border-kl-border-soft'" :aria-expanded="(pane === 'section').toString()">
            <div class="w-12 h-12 rounded-xl bg-kl-info-container text-kl-primary flex items-center justify-center mb-4">
                <x-icon name="list" class="w-6 h-6" />
            </div>
            <h3 class="text-lg font-bold text-kl-ink">{{ __('analytics.scope_section_title') }}</h3>
            <p class="text-sm text-kl-ink-muted mt-1">{{ __('analytics.scope_section_text') }}</p>
            <p class="text-xs font-semibold text-kl-primary mt-4"><span x-text="pane === 'section' ? '&uarr;' : '&darr;'"></span> {{ count($sections) }}</p>
        </button>

        {{-- Individual --}}
        <button type="button" @click="pane = pane === 'individual' ? null : 'individual'"
                class="rounded-3xl border border-kl-border-soft bg-kl-surface hover:border-kl-success hover:shadow-md transition p-6 text-left"
                :class="pane === 'individual' ? 'border-kl-success' : 'border-kl-border-soft'" :aria-expanded="(pane === 'individual').toString()">
            <div class="w-12 h-12 rounded-xl bg-kl-success-container text-kl-success flex items-center justify-center mb-4">
                <x-icon name="person" class="w-6 h-6" />
            </div>
            <h3 class="text-lg font-bold text-kl-ink">{{ __('analytics.scope_individual_title') }}</h3>
            <p class="text-sm text-kl-ink-muted mt-1">{{ __('analytics.scope_individual_text') }}</p>
            <p class="text-xs font-semibold text-kl-success mt-4"><span x-text="pane === 'individual' ? '&uarr;' : '&darr;'"></span> {{ ($total ?? $studentList->count()) }}</p>
        </button>
    </div>

    {{-- Section list --}}
    <div x-show="pane === 'section'" x-cloak style="display:none;" x-transition.opacity class="mt-6 rounded-3xl border border-kl-border-soft bg-kl-surface p-5">
        @forelse($sections as $name)
            @php $count = $paged ? ($sectionCounts[$name] ?? 0) : collect($students)->where('class_name', $name)->count(); @endphp
            @if($loop->first)<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">@endif
                <a href="{{ route($route, ['section' => $name]) }}"
                   class="flex items-center gap-3 rounded-xl border border-kl-border-soft px-4 py-3 hover:border-kl-primary hover:bg-kl-info-container transition">
                    <span class="w-3 h-3 rounded-full shrink-0" style="background-color: {{ \App\Models\Student::colorForSection($name) }}"></span>
                    <span class="font-semibold text-kl-ink truncate">{{ ($placements[$name] ?? null)?->section_display ?? \App\Models\Student::sectionLabel($name) }}</span>
                    <span class="ml-auto text-sm text-kl-ink-muted">{{ $count }}</span>
                </a>
            @if($loop->last)</div>@endif
        @empty
            <p class="text-sm text-kl-ink-muted text-center py-2">{{ __('analytics.scope_no_sections') }}</p>
        @endforelse
    </div>

    {{-- Student list --}}
    <div x-show="pane === 'individual'" x-cloak style="display:none;" x-transition.opacity class="mt-6 rounded-3xl border border-kl-border-soft bg-kl-surface p-5">
        @if($paged)
            <form method="GET" action="{{ route($route) }}" class="mb-3 flex flex-wrap items-end gap-3">
                <x-ui.field type="search" name="q" :label="__('analytics.scope_search')" :value="request('q')" />
                <x-records.filters :section-field="false" />
                <x-ui.filter-actions :reset="route($route)" />
            </form>
        @endif
        @if($studentList->isEmpty())
            <p class="text-sm text-kl-ink-muted text-center py-2">{{ __('analytics.scope_no_students') }}</p>
        @else
            @unless($paged)
            <input type="text" x-model="search" placeholder="{{ __('analytics.scope_search') }}"
                   class="w-full mb-3 rounded-lg border border-kl-border-soft px-3 py-2 text-sm focus:ring-2 focus:ring-kl-success outline-none">
            @endunless
            <div class="max-h-80 overflow-y-auto grid grid-cols-1 sm:grid-cols-2 gap-2">
                <template x-for="student in filtered" :key="student.id">
                    <a :href="student.url" class="flex items-center justify-between gap-3 rounded-xl border border-kl-border-soft px-4 py-3 hover:border-kl-success hover:bg-kl-success-container transition">
                        <span class="font-medium text-kl-ink truncate" x-text="student.name"></span>
                        <span class="text-xs text-kl-ink-muted shrink-0" x-text="student.section"></span>
                    </a>
                </template>
            </div>
            @if($paged)
                <div data-ajax-filter-scope>
                    <x-school-year.pagination :paginator="$students" />
                </div>
            @endif
            <p x-show="filtered.length === 0" class="text-sm text-kl-ink-muted text-center py-3">{{ __('analytics.scope_no_match') }}</p>
        @endif
    </div>
</div>
