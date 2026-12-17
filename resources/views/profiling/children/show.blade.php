@extends('profiling.layout')

@php $parentView = request()->routeIs('parent.children.show'); @endphp
@section('title', $student->name)
@section('page-title', __($parentView ? 'profiling.my_child' : 'profiling.child_profile'))
@section('page-subtitle', $student->name)

@section('content')
<div class="space-y-7">
    <x-school-year.feedback />
    @if($parentView)
        <div class="flex flex-wrap gap-2">
            <x-ui.button size="sm" variant="ghost" :href="route('parent.children.index')" data-back-button><x-icon name="arrow-back" class="size-4" />{{ __('profiling.back_to_my_child') }}</x-ui.button>
            @if($student->is_active)
                <x-ui.button size="sm" variant="secondary" :href="route('parent.interventions.index', ['child_id' => $student->id])">{{ __('interventions.title') }}</x-ui.button>
            @endif
        </div>
    @else
        <x-profiling.child-nav :student="$student" />
    @endif

    <x-ui.card class="flex flex-col gap-6 sm:flex-row">
        <x-ui.avatar :student="$student" size="lg" />
        <div class="min-w-0 grow space-y-4">
            <x-ui.page-header :title="$student->name">
                @unless($parentView)
                    <x-slot:actions>
                        <x-ui.button size="sm" variant="secondary" :href="route('children.edit', $student)">{{ __('profiling.edit_child') }}</x-ui.button>
                        @if($pendingReview)
                            <x-ui.button size="sm" :href="route('teacher.photo-reviews.show', $pendingReview)">{{ __('photo_reviews.title') }}</x-ui.button>
                        @endif
                    </x-slot:actions>
                @endunless
            </x-ui.page-header>
            @include('profiling.children.profile-facts')
        </div>
    </x-ui.card>
    @if($parentView && $student->is_active)
        @include('profiling.children.parent-photo-form')
    @endif
    @include('eccd.partials.child-progress')
</div>
@endsection
