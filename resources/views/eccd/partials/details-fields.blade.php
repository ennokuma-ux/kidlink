<fieldset class="space-y-3">
    <legend class="mb-2 text-lg font-bold">{{ __('eccd_checklist.snapshot') }}</legend>
    <div class="grid gap-4 sm:grid-cols-2">
        <x-ui.field name="place" :label="__('eccd_checklist.place')" :value="old('place', $evaluation?->place)" :maxlength="config('kidlink.eccd.max_detail_length')" required />
        <x-ui.field name="siblings_count" type="number" min="0" :max="config('kidlink.eccd.max_snapshot_count')" :label="__('eccd_checklist.siblings_count')" :value="old('siblings_count', $evaluation?->siblings_count)" required />
        <x-ui.field name="birth_order" type="number" min="1" :max="config('kidlink.eccd.max_snapshot_count')" :label="__('eccd_checklist.birth_order')" :value="old('birth_order', $evaluation?->birth_order)" required />
        <x-ui.field name="presently_studying" as="select" :label="__('eccd_checklist.presently_studying')" required>
            @php $studying = old('presently_studying', $evaluation === null ? '' : (int) $evaluation->presently_studying); @endphp
            <option value="" @selected($studying === '')></option>
            <option value="1" @selected((string) $studying === '1')>{{ __('eccd_checklist.yes') }}</option>
            <option value="0" @selected((string) $studying === '0')>{{ __('eccd_checklist.no') }}</option>
        </x-ui.field>
        <x-ui.field name="school_name" :label="__('eccd_checklist.school_name')" :value="old('school_name', $evaluation?->school_name)" :maxlength="config('kidlink.eccd.max_detail_length')" />
    </div>
</fieldset>

@if($canChooseStart)
    @include('eccd.partials.start-choice')
@endif

<details @if($evaluation?->examiner_notes || old('examiner_notes')) open @endif>
    <summary class="kl-focus cursor-pointer rounded-lg text-lg font-bold">{{ __('eccd_checklist.notes') }}</summary>
    <div class="mt-4 grid gap-4 sm:grid-cols-2">
        @foreach($noteFields as $key => $label)
            <x-ui.field :name="'examiner_notes['.$key.']'" :error-key="'examiner_notes.'.$key" as="textarea"
                :label="__('eccd_checklist.source_text', ['text' => $label])" :maxlength="config('kidlink.eccd.max_note_length')" rows="3">{{ old('examiner_notes.'.$key, $evaluation?->examiner_notes[$key] ?? '') }}</x-ui.field>
        @endforeach
    </div>
</details>
