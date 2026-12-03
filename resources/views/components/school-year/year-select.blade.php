@props(['year', 'locked' => false])

<x-ui.field as="select" name="school_year_id" :label="__('enrollment.fields.school_year')" required :disabled="$locked">
    @foreach(\App\Modules\SchoolYear\Models\SchoolYear::query()->orderByDesc('starts_on')->orderByDesc('id')->get(['id', 'label']) as $option)
        <option value="{{ $option->id }}" @selected($year->id === $option->id) @disabled($year->id !== $option->id)>
            {{ $option->label }}
        </option>
    @endforeach
</x-ui.field>
