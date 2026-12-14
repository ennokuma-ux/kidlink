@if($checklist?->status === \App\Modules\Eccd\Enums\EvaluationStatus::Draft)
    {{ __('cdw.ratio', ['count' => $checklist->marks_count, 'total' => $checklist->items_total]) }}
@else
    {{ __('cdw.no_value') }}
@endif
