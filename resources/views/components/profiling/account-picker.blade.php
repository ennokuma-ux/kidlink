@props(['id', 'name', 'kind', 'label', 'searchLabel', 'selected' => [], 'multiple' => false, 'disabled' => false])

<fieldset id="{{ $id }}" @disabled($disabled) class="space-y-2 rounded-xl border border-kl-border p-3"
    x-data="adminAccountPicker(@js(route('admin.users.picker', $kind)), @js($selected), @js($multiple))"
    @account-picker-selection.window="if ($event.detail.id === $el.id) reset($event.detail.choices)">
    <legend class="px-1 text-sm font-semibold text-kl-ink">{{ $label }}</legend>
    <input type="hidden" name="{{ $name }}" value="">
    <ul class="flex flex-wrap gap-2" aria-live="polite">
        <template x-for="choice in selected" :key="choice.id">
            <li>
                <input type="hidden" name="{{ $multiple ? $name.'[]' : $name }}" :value="choice.id">
                <x-ui.button variant="secondary" size="sm" @click="toggle(choice)"
                    ::aria-label="$el.dataset.remove + ' ' + choice.name" :data-remove="__('hardening.remove_selection')">
                    <span x-text="choice.name"></span>
                    <span aria-hidden="true">&times;</span>
                </x-ui.button>
            </li>
        </template>
    </ul>
    @foreach($errors->get($name) as $message)
        <p class="text-sm font-semibold text-kl-danger">{{ $message }}</p>
    @endforeach
    @foreach($errors->get($name.'.*') as $messages)
        @foreach($messages as $message)
            <p class="text-sm font-semibold text-kl-danger">{{ $message }}</p>
        @endforeach
    @endforeach
    <label class="block text-sm font-semibold text-kl-ink" for="{{ $id }}-search">{{ $searchLabel }}</label>
    <x-ui.input type="search" id="{{ $id }}-search" autocomplete="off" :maxlength="config('kidlink.ui.child_picker_query_limit')"
        x-model="search" @focus="if (!searched) load()" @input.debounce.300ms="load()" @keydown.enter.prevent="load()" />
    <p class="text-sm text-kl-danger" role="status" x-show="failed" x-cloak>{{ __('hardening.account_search_failed') }}</p>
    <p class="text-sm text-kl-ink-muted" role="status" x-show="searched && !failed && !loading && options.length === 0" x-cloak>{{ __('hardening.account_search_empty') }}</p>
    <ul class="max-h-40 space-y-1 overflow-y-auto" :aria-busy="loading">
        <template x-for="option in options" :key="option.id">
            <li>
                <x-ui.button variant="secondary" size="sm" class="w-full flex-wrap text-left"
                    @click="toggle(option)" ::aria-pressed="String(includes(option.id))">
                    <span x-text="option.name"></span>
                    <span class="break-all font-normal text-kl-ink-muted" x-text="option.email"></span>
                </x-ui.button>
            </li>
        </template>
    </ul>
    <x-ui.button size="sm" variant="secondary" x-show="next" x-cloak ::disabled="loading" @click="load(next)">{{ __('school_year.load_more') }}</x-ui.button>
</fieldset>
