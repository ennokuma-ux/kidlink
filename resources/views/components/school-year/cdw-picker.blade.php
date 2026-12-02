@props(['url', 'selected'])

<fieldset class="space-y-3 rounded-xl border border-kl-border/40 p-3" x-data="schoolYearCdwPicker(@js($url), @js($selected))">
    <legend class="px-1 text-sm font-semibold text-kl-ink">{{ __('school_year.fields.teacher_id') }}</legend>
    <input type="hidden" name="teacher_id" value="{{ $selected['id'] ?? '' }}" :value="selected?.id ?? ''">
    <div class="flex flex-wrap items-center gap-2">
        <x-ui.badge variant="info" aria-live="polite" :data-unassigned="__('school_year.unassigned')" x-text="selected?.name ?? $el.dataset.unassigned">
            {{ $selected['name'] ?? __('school_year.unassigned') }}
        </x-ui.badge>
        <x-ui.button variant="ghost" size="sm" @click="selected = null" x-show="selected" x-cloak>{{ __('school_year.clear_assignment') }}</x-ui.button>
    </div>
    @error('teacher_id')
        <p class="text-sm font-semibold text-kl-danger">{{ $message }}</p>
    @enderror
    <x-ui.field name="cdw_search" type="search" :label="__('school_year.cdw_search')" :help="__('school_year.cdw_search_help')"
        maxlength="255" autocomplete="off" x-model="search" @input.debounce.300ms="load()" @keydown.enter.prevent="load()" />
    <p class="text-sm text-kl-danger" role="status" x-show="failed" x-cloak>{{ __('school_year.cdw_search_error') }}</p>
    <p class="text-sm text-kl-ink-muted" role="status" x-show="!failed && !loading && workers.length === 0" x-cloak>{{ __('school_year.cdw_no_matches') }}</p>
    <ul class="max-h-56 space-y-1 overflow-y-auto" :aria-busy="loading">
        <template x-for="worker in workers" :key="worker.id">
            <li>
                <x-ui.button size="sm" variant="secondary" class="w-full flex-wrap !justify-start text-left"
                    @click="selected = worker" ::aria-pressed="String(selected?.id === worker.id)">
                    <span x-text="worker.name"></span>
                    <span class="break-all font-normal text-kl-ink-muted" x-text="worker.email"></span>
                </x-ui.button>
            </li>
        </template>
    </ul>
    <x-ui.button size="sm" variant="secondary" x-show="next" x-cloak ::disabled="loading" @click="load(next)">{{ __('school_year.load_more') }}</x-ui.button>
</fieldset>
