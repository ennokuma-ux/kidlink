@props(['name' => 'age_group', 'value' => null, 'filter' => false])

<x-ui.field as="select" :name="$name" :label="__('age_groups.filter')">
    <option value="">{{ __($filter ? 'age_groups.all' : 'profiling.placeholder') }}</option>
    @foreach(\App\Support\SectionPlacement::ranges() as $key => $range)
        <option value="{{ $key }}" @selected($value === $key)>{{ __('age_groups.'.$range['label']) }}</option>
    @endforeach
</x-ui.field>
