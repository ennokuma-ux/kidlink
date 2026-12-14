@extends(auth()->user()->role === 'super_admin' ? 'layouts.admin' : 'layouts.teacher')

@section('title', __('eccd_checklist.results'))
@section('page-title', __('eccd_checklist.title'))
@section('page-subtitle', $student->name)

@section('content')
<div class="mx-auto max-w-5xl space-y-7">
    @include('eccd.partials.assessment-heading')
    @include('eccd.partials.feedback')
    <x-ui.page-header :title="__('eccd_checklist.results')" :subtitle="$evaluation->tested_on->toDateString().' · '.$evaluation->examiner_name">
        <x-slot:actions>
            <x-ui.button variant="secondary" :href="route(auth()->user()->role === 'teacher' ? 'teacher.recommendations.index' : 'admin.recommendations.index', ['student' => $student->id, 'evaluation' => $evaluation->id])">{{ __('expert.evaluation_links') }}</x-ui.button>
            <x-ui.button variant="secondary" :href="route('eccd.evaluations.print', $evaluation)">{{ __('eccd_checklist.print') }}</x-ui.button>
            @can('reopen', $evaluation)
                <x-ui.confirm :title="__('eccd_checklist.reopen')" :consequence="__('eccd_checklist.reopen_effect')"
                    :verb="__('eccd_checklist.reopen')" :action="route('admin.eccd.reopen', $evaluation)">
                    <x-ui.field name="reason" as="textarea" :label="__('eccd_checklist.reason')" :maxlength="config('kidlink.eccd.max_note_length')" required>{{ old('reason') }}</x-ui.field>
                </x-ui.confirm>
            @endcan
        </x-slot:actions>
    </x-ui.page-header>

    @if($evaluation->needs_referral)
        <x-ui.alert variant="warning">
            <p class="font-bold">{{ __('eccd_checklist.referral') }}</p>
            <ul class="mt-2 list-disc space-y-1 pl-4">
                @foreach($followUp as $instruction)
                    <li>{{ __('eccd_checklist.source_text', ['text' => $instruction['instruction']]) }}</li>
                @endforeach
            </ul>
        </x-ui.alert>
    @endif

    <x-ui.card>
        @include('eccd.partials.score-table', ['assessment' => $evaluation])
    </x-ui.card>
    <x-ui.card class="space-y-6" :title="__('cdw.charts')">
        @include('eccd.partials.charts')
    </x-ui.card>
</div>
@endsection
