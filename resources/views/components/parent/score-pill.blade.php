@props(['score', 'percent' => false])

@php
    $tiers = config('kidlink.parent.score_tiers');
    [$variant, $label] = match (true) {
        $score >= $tiers['excellent'] => ['success', __('parent_ui.label_excellent')],
        $score >= $tiers['good'] => ['info', __('parent_ui.label_good')],
        default => ['warning', __('parent_ui.label_needs_work')],
    };
@endphp
<x-ui.badge :variant="$variant" class="font-mono">{{ $score }}{{ $percent ? '%' : '' }} <span class="font-sans">{{ $label }}</span></x-ui.badge>
