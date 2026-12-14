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
            <x-ui.button size="sm" variant="secondary" :href="route('parent.children.index')">{{ __('profiling.my_child') }}</x-ui.button>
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
            <x-profiling.facts :facts="[
                'last_name' => $student->last_name, 'first_name' => $student->first_name, 'middle_name' => $student->middle_name,
                'name_extension' => $student->name_extension, 'nickname' => $student->nickname,
                'sex' => \App\Modules\Profiling\Enums\StudentSex::tryFrom((string) $student->sex)?->label(),
                'date_of_birth' => $student->date_of_birth?->toDateString(), 'dominant_hand' => $student->handLabel(),
                'birthplace' => $student->birthplace,
                'birth_registered' => $student->birth_registered === null ? null : __($student->birth_registered ? 'profiling.yes' : 'profiling.no'),
                'religion' => $student->religion, 'ethnicity' => $student->ethnicity,
                'address_street' => $student->address_street, 'address_barangay' => $student->address_barangay,
                'address_city' => $student->address_city, 'address_province' => $student->address_province,
                'address_region' => $student->address_region,
            ]" />
            @if(filled($student->address) && !array_filter($student->only(array_keys(\App\Modules\Profiling\ChildProfileRules::address()))))
                <div class="text-sm">
                    <p class="font-semibold text-kl-ink-muted">{{ __('profiling.legacy_address') }}</p>
                    <p class="break-words">{{ $student->address }}</p>
                </div>
            @endif
        </div>
    </x-ui.card>
    @if($parentView && $student->is_active)
        @include('profiling.children.parent-photo-form')
    @endif
    @include('eccd.partials.child-progress')
</div>
@endsection
