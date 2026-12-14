{{--
    Who an activity is for: a group (section) or individual students.
    Include inside the add and edit forms:  @include('teacher.partials.activity-target', ['prefix' => 'add'])
    The picker pop-up is shared and lives once at the bottom of the page
    (teacher.partials.activity-student-picker).
--}}
@php
    $mode = old('target_mode', 'section');
    $input = 'w-full px-4 py-3 border border-kl-border-soft rounded-lg focus:ring-2 focus:ring-kl-primary outline-none';
@endphp
<div data-activity-target>
    <input type="hidden" name="target_mode" value="{{ $mode }}" data-target-mode>

    <label class="block text-sm font-medium text-kl-ink mb-2">{{ __('cdw.activity_target') }}</label>
    <div class="grid grid-cols-2 gap-2 p-1 rounded-xl bg-kl-surface-muted border border-kl-border-soft" role="group">
        <button type="button" data-mode-button="section"
                class="px-3 py-2 rounded-lg text-sm font-semibold transition">{{ __('cdw.activity_group') }}</button>
        <button type="button" data-mode-button="individual"
                class="px-3 py-2 rounded-lg text-sm font-semibold transition">{{ __('cdw.activity_individual') }}</button>
    </div>

    <div class="mt-3" data-panel="section">
        <label class="block text-xs font-semibold text-kl-ink-muted mb-1" for="{{ $prefix }}Group">{{ __('cdw.activity_group') }}</label>
        <select name="group_name" id="{{ $prefix }}Group" data-target-group class="{{ $input }}">
            <option value="">{{ __('cdw.activity_all') }}</option>
            @foreach($classNames as $className)
                <option value="{{ $className }}" @selected(old('group_name') === $className)>{{ $sections->firstWhere('name', $className)?->display_name ?? \App\Models\Student::sectionLabel($className) }}</option>
            @endforeach
        </select>
    </div>

    <div class="mt-3" data-panel="individual" hidden>
        <div class="flex items-center justify-between gap-3">
            <p class="text-sm text-kl-ink-muted"><span class="font-semibold text-kl-ink" data-target-count>0</span> {{ __('cdw.picker_selected') }}</p>
            <button type="button" data-open-picker
                    class="px-4 py-2 rounded-lg border border-kl-primary text-kl-primary bg-kl-surface hover:bg-kl-warning-container text-sm font-semibold transition">
                {{ __('cdw.picker_choose') }}
            </button>
        </div>
        <div class="mt-2 flex flex-wrap gap-2" data-target-chips></div>
        <p class="mt-2 text-xs text-kl-danger" data-target-error hidden>{{ __('cdw.activity_pick_required') }}</p>
        <div data-target-ids></div>
    </div>
</div>
