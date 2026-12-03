@extends('layouts.parent')

@section('title', __('parent_ui.milestones_title'))
@section('page-title', __('parent_ui.milestones_title'))

@section('content')
<div class="mx-auto max-w-5xl space-y-5">
    @if($child)
        <x-ui.card class="space-y-4">
            @include('eccd.partials.child-heading', ['student' => $child, 'subtitle' => __('parent_ui.milestones_title')])
            @if($children->total() > 1)
                <details @if($children->currentPage() > 1) open @endif>
                    <summary class="kl-focus cursor-pointer rounded-lg text-sm font-semibold">{{ __('eccd_checklist.child_choices') }}</summary>
                    <div class="mt-3 flex flex-wrap gap-2">
                        @foreach($children as $choice)
                            <x-ui.button size="sm" :variant="$choice->is($child) ? 'primary' : 'secondary'"
                                :href="route('parent.milestones.index', ['child_id' => $choice->id])">{{ $choice->name }}</x-ui.button>
                        @endforeach
                    </div>
                    <x-school-year.pagination :paginator="$children" />
                </details>
            @endif
        </x-ui.card>
        @include('eccd.partials.child-progress')
        @include('eccd.partials.legacy', ['showLegacyNotes' => false])
    @else
        <x-ui.card><x-ui.empty-state :message="__('parent_ui.no_child_selected')" /></x-ui.card>
    @endif
</div>
@endsection
