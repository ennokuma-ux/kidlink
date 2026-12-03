@props(['sections', 'current', 'target', 'filters' => [], 'showYear' => false, 'showUnplaced' => false])

<details class="space-y-2" @if($sections->currentPage() > 1) open @endif>
    <summary class="kl-touch kl-focus inline-flex cursor-pointer items-center gap-2 rounded-xl border border-kl-border px-3 text-sm font-semibold">
        {{ __('attendance.section') }}
        <span class="text-kl-ink-muted">{{ $current?->display_name ?? __('hardening.unplaced') }}</span>
    </summary>
    <ul class="flex flex-wrap gap-2" aria-label="{{ __('attendance.section') }}">
        @foreach($sections as $option)
            <li>
                <x-ui.button :href="route($target, ['section' => $option->id] + $filters)" size="sm"
                    :variant="$option->is($current) ? 'primary' : 'secondary'"
                    :aria-current="$option->is($current) ? 'true' : null">
                    {{ $option->display_name }}
                    @if($showYear)
                        <span class="font-normal">({{ $option->schoolYear->label }})</span>
                    @endif
                </x-ui.button>
            </li>
        @endforeach
        @if($showUnplaced)
            <li>
                <x-ui.button :href="route($target, ['section' => \App\Modules\Attendance\Enums\ReportGroup::Unplaced->value] + $filters)"
                    :variant="$current === null ? 'primary' : 'secondary'" :aria-current="$current === null ? 'true' : null" size="sm">
                    {{ __('hardening.unplaced') }}
                </x-ui.button>
            </li>
        @endif
    </ul>
    <x-school-year.pagination :paginator="$sections" />
</details>
