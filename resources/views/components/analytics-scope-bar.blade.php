@props(['route', 'scope', 'section' => '', 'student' => null, 'sort' => 'section', 'shown' => 0, 'total' => 0, 'legend' => [], 'placements' => []])

@php
    $label = match ($scope) {
        'individual' => __('analytics.scope_viewing_student', ['name' => $student?->name]),
        'section' => __('analytics.scope_viewing_section', ['name' => ($placements[$section] ?? null)?->section_display ?? \App\Models\Student::sectionLabel($section)]),
        default => __('analytics.scope_viewing_all'),
    };
    $keep = match ($scope) {
        'individual' => ['student' => $student?->id],
        'section' => ['section' => $section],
        default => ['scope' => 'all'],
    };
@endphp

<div class="rounded-3xl border border-kl-border-soft bg-kl-surface border border-kl-border-soft p-4 mb-6">
    <div class="flex flex-col sm:flex-row sm:items-center gap-3">
        <a href="{{ route($route) }}"
           class="inline-flex items-center gap-2 self-start px-4 py-2 rounded-lg border border-kl-border-soft text-sm font-semibold text-kl-ink hover:bg-kl-warning-container transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            {{ __('analytics.scope_back') }}
        </a>

        <div class="min-w-0 sm:flex-1">
            <p class="text-xs font-semibold uppercase tracking-wide text-kl-ink-muted">{{ __('analytics.scope_viewing') }}</p>
            <p class="font-bold text-kl-ink truncate">{{ $label }}</p>
        </div>

        <form method="GET" data-ajax-filter action="{{ route($route) }}" class="flex items-center gap-2">
            @foreach($keep as $key => $value)
                <input type="hidden" name="{{ $key }}" value="{{ $value }}">
            @endforeach
            <label for="analyticsSort" class="text-xs font-semibold uppercase tracking-wide text-kl-ink-muted">{{ __('analytics.sort_label') }}</label>
            <select name="sort" id="analyticsSort" onchange="this.form.requestSubmit()"
                    class="rounded-lg border border-kl-border-soft bg-kl-background px-3 py-2 text-sm text-kl-ink focus:ring-2 focus:ring-kl-primary outline-none">
                <option value="section" @selected($sort === 'section')>{{ __('analytics.sort_section') }}</option>
                <option value="name" @selected($sort === 'name')>{{ __('analytics.sort_name') }}</option>
                <option value="performance" @selected($sort === 'performance')>{{ __('analytics.sort_performance') }}</option>
            </select>
        </form>
    </div>

    @if($scope === 'all' && count($legend))
        <div class="flex flex-wrap items-center gap-x-5 gap-y-2 mt-4 pt-4 border-t border-kl-border-soft">
            <span class="text-xs font-semibold uppercase tracking-wide text-kl-ink-muted">{{ __('analytics.sections_label') }}</span>
            @foreach($legend as $item)
                <span class="inline-flex items-center gap-2 text-sm text-kl-ink-muted">
                    @php($placed = $placements[$item['label']] ?? null)
                    <x-records.label :token="$placed?->section_token ?? \App\Models\Student::sectionColorToken($item['label'])">
                        {{ $placed?->section_display ?? \App\Models\Student::sectionLabel($item['label']) }}
                    </x-records.label>
                    <span class="text-kl-ink-muted">{{ $item['total'] }}</span>
                </span>
            @endforeach
        </div>
    @endif
</div>
