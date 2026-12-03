@props(['sections' => [], 'historical' => false, 'sectionField' => true])

@if($sectionField)
    <x-ui.field as="select" name="section" :label="__('records.section')">
        <option value="">{{ __('records.all_sections') }}</option>
        @foreach($sections as $choice)
            <option value="{{ $choice->id }}" @selected((string) request('section') === (string) $choice->id)>
                {{ $choice->display_name }}{{ $historical && $choice->schoolYear ? ' ('.$choice->schoolYear->label.')' : '' }}
            </option>
        @endforeach
    </x-ui.field>
@endif
<x-profiling.age-group-select :value="request('age_group')" filter />
