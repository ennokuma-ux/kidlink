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
        <h2 class="text-2xl font-bold text-[#182438]">{{ __('analytics.scope_title') }}</h2>
        <p class="text-[#5f6873] mt-1">{{ __('analytics.scope_subtitle') }}</p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 md:gap-6">
        {{-- All --}}
        <a href="{{ route($route, ['scope' => 'all']) }}"
           class="group bg-white rounded-2xl shadow-sm border-2 border-transparent hover:border-[#ff8555] hover:shadow-md transition p-6 text-left">
            <div class="w-12 h-12 rounded-xl bg-[#fff0e6] text-[#ff8555] flex items-center justify-center mb-4">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
            </div>
            <h3 class="text-lg font-bold text-[#182438]">{{ __('analytics.scope_all_title') }}</h3>
            <p class="text-sm text-[#5f6873] mt-1">{{ __('analytics.scope_all_text') }}</p>
            <p class="text-xs font-semibold text-[#ff8555] mt-4">{{ __('analytics.scope_students_count', ['count' => ($total ?? $studentList->count())]) }} &rarr;</p>
        </a>

        {{-- Sections --}}
        <button type="button" @click="pane = pane === 'section' ? null : 'section'"
                class="bg-white rounded-2xl shadow-sm border-2 hover:border-[#1982c4] hover:shadow-md transition p-6 text-left"
                :class="pane === 'section' ? 'border-[#1982c4]' : 'border-transparent'" :aria-expanded="(pane === 'section').toString()">
            <div class="w-12 h-12 rounded-xl bg-[#e1f0f8] text-[#1982c4] flex items-center justify-center mb-4">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
            </div>
            <h3 class="text-lg font-bold text-[#182438]">{{ __('analytics.scope_section_title') }}</h3>
            <p class="text-sm text-[#5f6873] mt-1">{{ __('analytics.scope_section_text') }}</p>
            <p class="text-xs font-semibold text-[#1982c4] mt-4"><span x-text="pane === 'section' ? '&uarr;' : '&darr;'"></span> {{ count($sections) }}</p>
        </button>

        {{-- Individual --}}
        <button type="button" @click="pane = pane === 'individual' ? null : 'individual'"
                class="bg-white rounded-2xl shadow-sm border-2 hover:border-[#8ac926] hover:shadow-md transition p-6 text-left"
                :class="pane === 'individual' ? 'border-[#8ac926]' : 'border-transparent'" :aria-expanded="(pane === 'individual').toString()">
            <div class="w-12 h-12 rounded-xl bg-[#ecf7d6] text-[#8ac926] flex items-center justify-center mb-4">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
            </div>
            <h3 class="text-lg font-bold text-[#182438]">{{ __('analytics.scope_individual_title') }}</h3>
            <p class="text-sm text-[#5f6873] mt-1">{{ __('analytics.scope_individual_text') }}</p>
            <p class="text-xs font-semibold text-[#8ac926] mt-4"><span x-text="pane === 'individual' ? '&uarr;' : '&darr;'"></span> {{ ($total ?? $studentList->count()) }}</p>
        </button>
    </div>

    {{-- Section list --}}
    <div x-show="pane === 'section'" x-cloak style="display:none;" x-transition.opacity class="mt-6 bg-white rounded-2xl shadow-sm p-5">
        @forelse($sections as $name)
            @php $count = $paged ? ($sectionCounts[$name] ?? 0) : collect($students)->where('class_name', $name)->count(); @endphp
            @if($loop->first)<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">@endif
                <a href="{{ route($route, ['section' => $name]) }}"
                   class="flex items-center gap-3 rounded-xl border border-[#f1e7cc] px-4 py-3 hover:border-[#1982c4] hover:bg-[#f2f8fc] transition">
                    <span class="w-3 h-3 rounded-full shrink-0" style="background-color: {{ \App\Models\Student::colorForSection($name) }}"></span>
                    <span class="font-semibold text-[#182438] truncate">{{ ($placements[$name] ?? null)?->section_display ?? \App\Models\Student::sectionLabel($name) }}</span>
                    <span class="ml-auto text-sm text-[#6b7280]">{{ $count }}</span>
                </a>
            @if($loop->last)</div>@endif
        @empty
            <p class="text-sm text-[#6b7280] text-center py-2">{{ __('analytics.scope_no_sections') }}</p>
        @endforelse
    </div>

    {{-- Student list --}}
    <div x-show="pane === 'individual'" x-cloak style="display:none;" x-transition.opacity class="mt-6 bg-white rounded-2xl shadow-sm p-5">
        @if($paged)
            <form method="GET" action="{{ route($route) }}" class="mb-3 flex flex-wrap items-end gap-3">
                <x-ui.field type="search" name="q" :label="__('analytics.scope_search')" :value="request('q')" />
                <x-records.filters :section-field="false" />
                <x-ui.button type="submit" variant="secondary">{{ __('audit.filter') }}</x-ui.button>
            </form>
        @endif
        @if($studentList->isEmpty())
            <p class="text-sm text-[#6b7280] text-center py-2">{{ __('analytics.scope_no_students') }}</p>
        @else
            @unless($paged)
            <input type="text" x-model="search" placeholder="{{ __('analytics.scope_search') }}"
                   class="w-full mb-3 rounded-lg border border-[#f1e7cc] px-3 py-2 text-sm focus:ring-2 focus:ring-[#8ac926] outline-none">
            @endunless
            <div class="max-h-80 overflow-y-auto grid grid-cols-1 sm:grid-cols-2 gap-2">
                <template x-for="student in filtered" :key="student.id">
                    <a :href="student.url" class="flex items-center justify-between gap-3 rounded-xl border border-[#f1e7cc] px-4 py-3 hover:border-[#8ac926] hover:bg-[#f3faee] transition">
                        <span class="font-medium text-[#182438] truncate" x-text="student.name"></span>
                        <span class="text-xs text-[#6b7280] shrink-0" x-text="student.section"></span>
                    </a>
                </template>
            </div>
            @if($paged)
                <div data-ajax-filter-scope>
                    <x-school-year.pagination :paginator="$students" />
                </div>
            @endif
            <p x-show="filtered.length === 0" class="text-sm text-[#6b7280] text-center py-3">{{ __('analytics.scope_no_match') }}</p>
        @endif
    </div>
</div>
