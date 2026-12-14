@if($checklist?->status === \App\Modules\Eccd\Enums\EvaluationStatus::Finalized)
    <x-ui.badge variant="success">{{ $checklist->status->label() }}</x-ui.badge>
@elseif($checklist)
    <x-ui.badge variant="info">{{ __('cdw.in_progress') }}</x-ui.badge>
@else
    <x-ui.badge>{{ __('analytics.not_started') }}</x-ui.badge>
@endif
