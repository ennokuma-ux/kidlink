@extends('profiling.layout')

@section('title', __('profiling.guardians'))
@section('page-title', __('profiling.guardians'))
@section('page-subtitle', $student->name)

@section('content')
<div class="space-y-7">
    <x-school-year.feedback />
    <x-profiling.child-nav :student="$student" />
    <x-ui.page-header :title="$student->name" />

    @if(auth()->user()->role === 'teacher')
        <form method="GET" action="{{ route('children.guardians.index', $student) }}" class="flex flex-wrap items-end gap-3">
            <x-records.filters :sections="$sections" />
            <x-ui.filter-actions :reset="route('children.guardians.index', $student)" />
        </form>
    @endif
    @forelse($guardians as $guardian)
        <x-ui.card class="space-y-4">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-lg font-semibold">{{ $guardian->name ?: __('profiling.unspecified') }}</h2>
                    <p class="text-sm text-kl-ink-muted">
                        {{ \App\Modules\Profiling\Enums\GuardianRelationship::from($guardian->pivot->relationship)->label() }}
                        @if($guardian->age !== null) &middot; {{ trans_choice('profiling.age_years', $guardian->age) }} @endif
                    </p>
                </div>
                @if($guardian->pivot->is_primary)
                    <x-ui.badge variant="success" data-primary-guardian><x-icon name="checkmark-circle" class="size-4" />{{ __('profiling.primary_guardian') }}</x-ui.badge>
                @endif
            </div>
            <x-profiling.fact-groups :groups="[
                'personal' => ['date_of_birth' => $guardian->date_of_birth?->toDateString(), 'educational_attainment' => $guardian->educational_attainment?->label()],
                'work' => ['occupation' => $guardian->occupation, 'occupational_status' => $guardian->occupational_status?->label()],
                'contact' => ['contact' => $guardian->contact, 'login_email' => $guardian->user?->email],
                'address' => array_filter($guardian->only(array_keys(\App\Modules\Profiling\ChildProfileRules::address()))),
            ]" />
            <div class="flex flex-wrap gap-2">
                @can('update', [$guardian, $student])
                    <x-ui.button size="sm" variant="secondary" :href="route('children.guardians.edit', [$student, $guardian])">{{ __('profiling.edit') }}</x-ui.button>
                    <x-ui.confirm :action="route('children.guardians.destroy', [$student, $guardian])" method="DELETE"
                        :title="__('profiling.archive_guardian')" :trigger="__('profiling.archive_guardian')"
                        :verb="__('profiling.archive_guardian')" variant="danger" icon="archive" :consequence="__('profiling.archive_confirm')" />
                @endcan
                <x-ui.confirm :action="route('children.guardians.unlink', [$student, $guardian])" method="DELETE"
                    :title="__('profiling.unlink_guardian')" :trigger="__('profiling.unlink_guardian')"
                    :verb="__('profiling.unlink_guardian')" variant="neutral" icon="unlink" :consequence="__('profiling.unlink_confirm')" />
            </div>
        </x-ui.card>
    @empty
        <x-ui.empty-state :message="__('profiling.guardian_empty')" />
    @endforelse
    <x-school-year.pagination :paginator="$guardians" />

    <x-ui.card class="space-y-4">
        <x-ui.page-header :title="__('profiling.link_existing_guardian')" />
        <form action="{{ route('children.guardians.index', $student) }}" method="GET" class="flex flex-wrap items-end gap-3">
            <x-ui.field name="q" :label="__('profiling.search_guardians')" type="search" :value="$search" />
            <x-ui.filter-actions icon="search" :apply="__('profiling.search')" :reset="route('children.guardians.index', $student)" />
        </form>
        @forelse($matches as $match)
            @php
                $linkRoute = $match->kind === \App\Modules\Profiling\Enums\GuardianChoiceKind::Account->value
                    ? 'children.guardians.link-account'
                    : 'children.guardians.link';
            @endphp
            <details class="rounded-xl border border-kl-border/40 p-3">
                <summary class="kl-focus cursor-pointer font-semibold">
                    {{ trim($match->first_name.' '.$match->last_name) ?: __('profiling.unspecified') }}
                    @if($match->email !== null)
                        <x-ui.badge variant="info" class="break-all">
                            {{ __('profiling.guardian_has_login') }} &middot; {{ $match->email }}
                        </x-ui.badge>
                    @endif
                    @if(filled($match->contact))
                        <span class="block text-sm font-normal text-kl-ink-muted">
                            {{ __('profiling.fields.contact') }} &middot; {{ $match->contact }}
                        </span>
                    @endif
                    @if($match->child_names->isNotEmpty())
                        <span class="block text-sm font-normal text-kl-ink-muted">
                            {{ __('profiling.guardian_linked_children') }} &middot; {{ $match->child_names->join(', ') }}
                        </span>
                    @endif
                </summary>
                <form method="POST" action="{{ route($linkRoute, [$student, $match->id]) }}" class="mt-3 flex flex-wrap items-end gap-3">
                    @csrf
                    <x-ui.field as="select" name="relationship" :id="'match-relationship-'.$match->kind.'-'.$match->id" :label="__('profiling.fields.relationship')" required>
                        <option value="">{{ __('profiling.placeholder') }}</option>
                        @foreach(\App\Modules\Profiling\Enums\GuardianRelationship::cases() as $relationship)
                            <option value="{{ $relationship->value }}">{{ $relationship->label() }}</option>
                        @endforeach
                    </x-ui.field>
                    <label class="flex items-center gap-2 text-sm font-semibold text-kl-ink">
                        <input class="kl-focus size-4 accent-kl-accent" type="checkbox" name="is_primary" value="1">
                        {{ __('profiling.primary_guardian') }}
                    </label>
                    <x-ui.button type="submit" size="sm">{{ __('profiling.link_guardian') }}</x-ui.button>
                </form>
            </details>
        @empty
            <x-ui.empty-state :message="__('profiling.no_guardian_matches')" />
        @endforelse
        <x-school-year.pagination :paginator="$matches" />

        <x-ui.button variant="secondary" :href="route('children.guardians.create', $student)">{{ __('profiling.add_new_guardian') }}</x-ui.button>
    </x-ui.card>
</div>
@endsection
