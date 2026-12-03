<div class="flex flex-wrap items-center justify-between gap-4">
    @include('eccd.partials.child-heading', [
        'student' => $evaluation->student,
        'subtitle' => $evaluation->instrument->label().' · '.__('eccd_checklist.evaluation_number', ['number' => $evaluation->bookletSequence()]),
    ])
    <x-ui.button variant="secondary" size="sm" :href="route('children.eccd', $evaluation->student_id)">{{ __('eccd_checklist.title') }}</x-ui.button>
</div>
