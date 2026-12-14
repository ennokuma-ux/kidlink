@extends('layouts.teacher')

@section('title', __('eccd_checklist.review'))
@section('page-title', __('eccd_checklist.title'))
@section('page-subtitle', $evaluation->student->name)

@section('content')
<div class="mx-auto max-w-4xl space-y-5">
    @include('eccd.partials.assessment-heading')
    @include('eccd.partials.feedback')
    <x-ui.page-header :title="__('eccd_checklist.review')">
        <x-slot:actions><x-ui.button variant="secondary" :href="route('eccd.evaluations.checklist', $evaluation)">{{ __('eccd_checklist.back_to_checklist') }}</x-ui.button></x-slot:actions>
    </x-ui.page-header>
    @if($token)
        <x-ui.alert variant="success">{{ __('eccd_checklist.review_ready') }}</x-ui.alert>
        <x-ui.confirm :title="__('eccd_checklist.finalize')" :consequence="__('eccd_checklist.finalize_effect')"
            :verb="__('eccd_checklist.finalize')" variant="primary" :action="route('eccd.evaluations.finalize', $evaluation)">
            <input type="hidden" name="review_token" value="{{ $token }}">
        </x-ui.confirm>
    @else
        <x-ui.alert variant="warning">{{ __('eccd_checklist.errors.incomplete') }}</x-ui.alert>
    @endif
    @foreach($progress as $key => $group)
        <x-ui.card class="space-y-3">
            <x-ui.page-header :title="__('eccd.domain_'.$key)">
                <x-slot:actions>
                    <x-ui.button variant="secondary" size="sm" :href="route('eccd.evaluations.checklist', [$evaluation, $key])">{{ __('eccd_checklist.checklist') }}</x-ui.button>
                </x-slot:actions>
            </x-ui.page-header>
            @foreach(['unmarked' => 'unmarked', 'missingComments' => 'needs_comment'] as $field => $label)
                @if($group[$field])
                    <h3 class="font-semibold">{{ __('eccd_checklist.'.$label) }}</h3>
                    <ul class="grid gap-1 pl-4 text-sm text-kl-ink-muted">
                        @foreach($group[$field] as $item)
                            <li><a class="kl-focus underline" href="{{ route('eccd.evaluations.checklist', [$evaluation, $key, 'page' => intdiv($group['domain']->items->search($item), $pageSize) + 1]) }}#item-{{ $item->id }}">{{ $item->number }}. {{ __('eccd_checklist.source_text', ['text' => $item->text]) }}</a></li>
                        @endforeach
                    </ul>
                @endif
            @endforeach
            <ol class="space-y-2 text-sm">
                @foreach($group['domain']->items as $item)
                    @php($saved = $group['marks'][$item->id] ?? null)
                    @if($saved)
                        <li class="flex flex-wrap items-baseline gap-2">
                            <span>{{ $item->number }}. {{ __('eccd_checklist.source_text', ['text' => $item->text]) }}</span>
                            <x-ui.badge>{{ $saved->mark->label() }}</x-ui.badge>
                            @if($saved->comment)<p class="w-full whitespace-pre-line text-kl-ink-muted">{{ $saved->comment }}</p>@endif
                        </li>
                    @endif
                @endforeach
            </ol>
        </x-ui.card>
    @endforeach
</div>
@endsection
