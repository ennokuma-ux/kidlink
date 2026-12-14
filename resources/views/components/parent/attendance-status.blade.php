@props(['status' => null])

@if($status)
    <x-attendance.mark :status="$status" :attributes="$attributes" />
@else
    <x-ui.badge :attributes="$attributes">{{ __('parent_ui.not_recorded') }}</x-ui.badge>
@endif
