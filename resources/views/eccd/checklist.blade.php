@extends('layouts.teacher')

@section('title', __('eccd_checklist.checklist'))
@section('page-title', __('eccd_checklist.title'))
@section('page-subtitle', $evaluation->student->name)

@section('content')
@php
    $recordOne = $evaluation->instrument === \App\Modules\Eccd\Enums\Instrument::RecordOne;
    $limit = config('kidlink.eccd.stop_after_absences');
@endphp
<div class="mx-auto max-w-6xl space-y-5">
    @include('eccd.partials.assessment-heading')
    @include('eccd.partials.feedback')
    <div class="space-y-5">
        <x-ui.card class="space-y-3">
            <nav aria-label="{{ __('eccd_checklist.domain') }}" class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                @foreach($tabs as $key => $group)
                    @php
                        $selected = $active->key === $key;
                        $progressLabel = __('eccd_checklist.progress', ['done' => $group->completed, 'total' => $group->item_count]);
                    @endphp
                    <a href="{{ route('eccd.evaluations.checklist', [$evaluation, $key]) }}"
                        class="kl-focus min-w-0 rounded-lg border px-3 py-2 {{ $selected ? 'border-kl-accent bg-kl-accent/10' : 'border-kl-border/40 hover:bg-kl-surface-muted' }}"
                        @if($selected) aria-current="page" @endif>
                        <span class="block text-sm font-semibold">{{ __('eccd.domain_'.$key) }}</span>
                        <progress class="mt-2 block h-2 w-full accent-kl-accent" max="{{ $group->item_count }}" value="{{ $group->completed }}" aria-label="{{ $progressLabel }}"></progress>
                        <span class="mt-1 block text-xs text-kl-ink-muted">{{ $progressLabel }}</span>
                    </a>
                @endforeach
            </nav>
            <div class="flex flex-wrap gap-2">
                <x-ui.button variant="secondary" size="sm" :href="route('eccd.evaluations.edit', $evaluation)">{{ __('eccd_checklist.edit_details') }}</x-ui.button>
                <x-ui.button size="sm" :href="route('eccd.evaluations.review', $evaluation)">{{ __('eccd_checklist.review') }}</x-ui.button>
            </div>
        </x-ui.card>

        <div class="min-w-0 space-y-4">
            <x-ui.page-header :title="__('eccd.domain_'.$active->key)" />
            @if($recordOne)
                @if($canChooseStart)
                    <x-ui.card>
                        <form method="POST" action="{{ route('eccd.evaluations.start-point', $evaluation) }}" class="flex flex-wrap items-end gap-3">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="revision" value="{{ $evaluation->revision }}">
                            @include('eccd.partials.start-choice')
                            <x-ui.button type="submit" variant="secondary">{{ __('eccd_checklist.save_start_point') }}</x-ui.button>
                        </form>
                    </x-ui.card>
                @endif
                <div class="space-y-2" id="domain-stop">
                    @unless($canChooseStart)
                        <p class="text-sm text-kl-ink-muted">{{ __('eccd_checklist.start_point_saved', ['point' => $evaluation->start_point->label()]) }}</p>
                    @endunless
                    @if($current['stopped'])
                        <x-ui.alert variant="warning">
                            <div class="space-y-3">
                                <p>{{ __('eccd_checklist.stopped', ['limit' => $limit]) }}</p>
                                @include('eccd.partials.undo', ['item' => $current['last']])
                            </div>
                        </x-ui.alert>
                    @else
                        <p role="status" class="text-sm font-semibold">{{ __('eccd_checklist.stop_progress', ['count' => $current['streak'], 'limit' => $limit]) }}</p>
                    @endif
                </div>
            @else
                <p class="text-sm text-kl-ink-muted">{{ __('eccd_checklist.record_2_rule') }}</p>
            @endif
            @if(! $current['stopped'] && $current['unmarked'] === [])
                <x-ui.alert variant="success">{{ __('eccd_checklist.complete') }}</x-ui.alert>
            @endif

            <x-school-year.pagination :paginator="$items" />
            <ol class="space-y-3">
                @foreach($items as $item)
                    @if($item->section && ($loop->first || $item->section !== $items[$loop->index - 1]->section))
                        <li class="pt-2"><h3 class="font-bold text-kl-ink">{{ $item->section->label() }}</h3></li>
                    @endif
                    <li id="item-{{ $item->id }}" class="scroll-mt-4">
                        @include('eccd.partials.item', [
                            'saved' => $current['marks'][$item->id] ?? null,
                            'editable' => ! $recordOne || $item->id === $current['next']?->id || $item->id === $current['last']?->id,
                            'undoable' => $recordOne && ! $current['stopped'] && $item->id === $current['last']?->id,
                        ])
                    </li>
                @endforeach
            </ol>
            <x-school-year.pagination :paginator="$items" />
        </div>
    </div>
</div>
@endsection
