{{-- Shared "choose students" pop-up for the activity planner. Driven by window.activityTarget (see activities.blade.php). --}}
<div id="studentPickerModal" class="fixed inset-0 bg-kl-identity-navy/50 hidden z-[60] flex items-start sm:items-center justify-center p-4 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="studentPickerTitle">
    <div class="bg-kl-surface rounded-2xl w-full max-w-xl max-h-[90vh] flex flex-col shadow-2xl">
        <div class="flex items-center justify-between px-6 pt-5 pb-3">
            <h3 id="studentPickerTitle" class="text-lg font-bold text-kl-ink">{{ __('cdw.picker_choose') }}</h3>
            <button type="button" data-picker-close class="text-kl-ink-muted hover:text-kl-ink-muted text-2xl leading-none" aria-label="{{ __('cdw.close') }}">&times;</button>
        </div>

        <div class="px-6 pb-3 space-y-3 border-b border-kl-border-soft">
            <input type="search" id="pickerSearch" placeholder="{{ __('cdw.picker_search') }}" autocomplete="off"
                   class="w-full px-4 py-2.5 border border-kl-border-soft rounded-lg focus:ring-2 focus:ring-kl-primary outline-none text-sm">
            <div class="grid grid-cols-1 min-[420px]:grid-cols-3 gap-2">
                <select id="pickerSection" class="px-3 py-2 border border-kl-border-soft rounded-lg text-sm focus:ring-2 focus:ring-kl-primary outline-none">
                    <option value="">{{ __('records.all_sections') }}</option>
                    @foreach($sections as $section)
                        <option value="{{ $section->id }}">{{ $section->display_name }}</option>
                    @endforeach
                </select>
                <select id="pickerAge" class="px-3 py-2 border border-kl-border-soft rounded-lg text-sm focus:ring-2 focus:ring-kl-primary outline-none">
                    <option value="">{{ __('age_groups.all') }}</option>
                    @foreach(\App\Support\SectionPlacement::ranges() as $group => $range)
                        <option value="{{ $group }}">{{ __('age_groups.'.$range['label']) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-center justify-between text-xs">
                <span class="text-kl-ink-muted"><span id="pickerSelectedCount" class="font-semibold text-kl-ink">0</span> {{ __('cdw.picker_selected') }} · <span id="pickerShownCount">0</span> {{ __('cdw.picker_shown') }}</span>
                <span class="flex items-center gap-3">
                    <button type="button" id="pickerSelectShown" class="font-semibold text-kl-primary hover:text-kl-info">{{ __('cdw.picker_select_shown') }}</button>
                    <button type="button" id="pickerClear" class="font-semibold text-kl-ink-muted hover:text-kl-ink">{{ __('cdw.picker_clear') }}</button>
                </span>
            </div>
        </div>

        <ul id="pickerList" class="flex-1 overflow-y-auto px-3 py-2 divide-y divide-kl-border-soft"></ul>
        <p id="pickerEmpty" class="px-6 py-8 text-center text-sm text-kl-ink-muted" hidden>{{ __('cdw.picker_empty') }}</p>

        <div class="flex justify-between gap-3 px-6 py-2">
            <x-ui.button id="pickerPrev" size="sm" variant="secondary" disabled>{{ __('school_year.pagination.previous') }}</x-ui.button>
            <x-ui.button id="pickerNext" size="sm" variant="secondary" disabled>{{ __('school_year.pagination.next') }}</x-ui.button>
        </div>
        <div class="flex justify-end gap-3 px-6 py-4 border-t border-kl-border-soft">
            <button type="button" data-picker-close class="px-5 py-2.5 border border-kl-border-soft rounded-lg text-kl-ink hover:bg-kl-surface-muted transition">{{ __('teacher.cancel') }}</button>
            <button type="button" id="pickerDone" class="px-5 py-2.5 bg-kl-primary text-kl-on-primary rounded-lg hover:bg-kl-info transition font-medium">{{ __('cdw.picker_done') }}</button>
        </div>
    </div>
</div>
