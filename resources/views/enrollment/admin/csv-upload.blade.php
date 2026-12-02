@extends('profiling.layout')

@section('title', __('enrollment.csv.title'))
@section('page-title', __('enrollment.csv.title'))

@section('content')
<div class="max-w-4xl space-y-4">
    <x-school-year.feedback />
    <x-ui.page-header :title="__('enrollment.csv.title')" :subtitle="__('enrollment.csv.intro')">
        <x-slot:actions>
            <x-ui.button variant="secondary" :href="route('admin.enrollment-imports.template')">{{ __('enrollment.csv.template') }}</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>
    <x-ui.card class="space-y-4">
        <form method="POST" action="{{ route('admin.enrollment-imports.store') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf
            <x-ui.field name="csv" type="file" accept=".csv,text/csv" :label="__('enrollment.csv.file')" required />
            <x-ui.button type="submit">{{ __('enrollment.csv.upload') }}</x-ui.button>
        </form>
        <div class="space-y-2 border-t border-kl-border/40 pt-4 text-sm text-kl-ink-muted">
            <p>{{ __('enrollment.csv.instructions') }}</p>
            <p>{{ __('enrollment.csv.identity_help') }}</p>
            <p>{{ __('enrollment.csv.experience_help') }}</p>
            <dl class="grid gap-2 sm:grid-cols-2">
                @foreach([
                    'profiling.fields.sex' => \App\Modules\Profiling\Enums\StudentSex::cases(),
                    'profiling.fields.dominant_hand' => \App\Modules\Profiling\Enums\Handedness::cases(),
                    'profiling.fields.relationship' => \App\Modules\Profiling\Enums\GuardianRelationship::cases(),
                    'profiling.fields.educational_attainment' => \App\Modules\Profiling\Enums\EducationalAttainment::cases(),
                    'profiling.fields.occupational_status' => \App\Modules\Profiling\Enums\OccupationalStatus::cases(),
                    'enrollment.fields.session' => \App\Modules\SchoolYear\Enums\SectionSession::cases(),
                    'enrollment.fields.status' => \App\Modules\Enrollment\Enums\EnrollmentStatus::cases(),
                    'enrollment.fields.participation' => \App\Modules\Enrollment\Enums\Participation::cases(),
                ] as $label => $options)
                    <div>
                        <dt class="font-semibold text-kl-ink">{{ __($label) }}</dt>
                        <dd class="break-words">{{ implode(', ', array_column($options, 'value')) }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </x-ui.card>
</div>
@endsection
