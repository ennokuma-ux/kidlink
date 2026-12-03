<x-ui.card id="assessment-terms" class="space-y-4">
    <x-ui.page-header :title="__('eccd_terms.title')" />
    @if($year->isEditable())
        @if($errors->has('terms'))
            <x-ui.alert variant="danger">{{ $errors->first('terms') }}</x-ui.alert>
        @endif
        <form method="POST" action="{{ route('admin.school-years.assessment-terms.update', $year) }}" class="space-y-4">
            @csrf
            @method('PUT')
            @for($index = 0; $index < \App\Modules\SchoolYear\AssessmentTermDates::COUNT; $index++)
                @php($term = $terms->get($index))
                <fieldset class="space-y-2">
                    <legend class="font-semibold">{{ __('eccd_terms.term', ['number' => $index + 1]) }}</legend>
                    <div class="grid gap-3 sm:grid-cols-3">
                        <x-ui.field :name="'terms['.$index.'][name]'" :error-key="'terms.'.$index.'.name'" :label="__('eccd_terms.name')"
                            :value="old('terms.'.$index.'.name', $term?->name)" :maxlength="config('kidlink.school_year.assessment_term_name_length')" />
                        <x-ui.field type="date" :name="'terms['.$index.'][starts_on]'" :error-key="'terms.'.$index.'.starts_on'"
                            :label="__('school_year.fields.starts_on')" :value="old('terms.'.$index.'.starts_on', $term?->starts_on->toDateString())"
                            :min="$year->starts_on" :max="$year->ends_on" required />
                        <x-ui.field type="date" :name="'terms['.$index.'][ends_on]'" :error-key="'terms.'.$index.'.ends_on'"
                            :label="__('school_year.fields.ends_on')" :value="old('terms.'.$index.'.ends_on', $term?->ends_on->toDateString())"
                            :min="$year->starts_on" :max="$year->ends_on" required />
                    </div>
                </fieldset>
            @endfor
            <x-ui.button type="submit">{{ __('eccd_terms.save') }}</x-ui.button>
        </form>
    @else
        <dl class="grid gap-3 sm:grid-cols-3">
            @foreach($terms as $term)
                <div>
                    <dt class="font-semibold">{{ $term->label() }}</dt>
                    <dd>{{ __('school_year.dates', ['start' => $term->starts_on->toDateString(), 'end' => $term->ends_on->toDateString()]) }}</dd>
                </div>
            @endforeach
        </dl>
    @endif
</x-ui.card>
