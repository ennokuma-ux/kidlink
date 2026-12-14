@props(['name', 'selected' => null, 'section' => null, 'label' => null])

<div x-data="{ q: '', matches: [], pending: null, endpoint: @js(route('teacher.records.children')), section: @js($section ?? ''), ageGroup: @js(request('age_group', '')) }" class="relative w-full max-w-sm" data-no-loader>
    <input type="hidden" name="{{ $name }}" value="{{ $selected?->id }}" x-ref="chosen">
    <x-ui.field :id="'search-'.$name" type="search" :name="'search_'.$name" :label="$label ?? __('eccd_checklist.find_child')"
        autocomplete="off" x-model="q" x-bind:name="null"
        x-on:input.debounce.250ms="
            pending?.abort();
            matches = [];
            if (q.trim().length) {
                pending = new AbortController();
                const params = new URLSearchParams({ q, class_name: section, age_group: ageGroup });
                fetch(endpoint + '?' + params, { signal: pending.signal, headers: { Accept: 'application/json' } })
                    .then(response => response.ok ? response.json() : null)
                    .then(data => { if (data) matches = data.children; })
                    .catch(error => { if (error.name !== 'AbortError') matches = []; });
            }
        " />
    @if($selected)
        <div class="mt-2 flex items-center gap-2">
            <span class="text-sm font-semibold">{{ $selected->name }}</span>
            <x-ui.button variant="secondary" size="sm" x-on:click="$refs.chosen.value = ''; $el.form.requestSubmit()">{{ __('profiling.clear_filters') }}</x-ui.button>
        </div>
    @endif
    <ul x-cloak x-show="matches.length" class="absolute inset-x-0 z-10 mt-2 max-h-60 overflow-y-auto rounded-xl border border-kl-border bg-kl-surface shadow-md">
        <template x-for="match in matches" :key="match.id">
            <li>
                <x-ui.button class="w-full justify-start" variant="ghost" size="sm" x-text="match.name"
                    x-on:click="$refs.chosen.value = match.id; $el.form.requestSubmit()" />
            </li>
        </template>
    </ul>
</div>
