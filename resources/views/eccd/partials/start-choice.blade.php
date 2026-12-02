<x-ui.field name="start_point" as="select" :label="__('eccd_checklist.start_point')" :help="__('eccd_checklist.optional_help')">
    @foreach(\App\Modules\Eccd\Enums\StartPoint::cases() as $point)
        <option value="{{ $point->value }}" @selected(old('start_point', $evaluation?->start_point?->value) === $point->value)>{{ $point->label() }}</option>
    @endforeach
</x-ui.field>
