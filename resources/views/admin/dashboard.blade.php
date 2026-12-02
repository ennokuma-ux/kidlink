@extends('layouts.admin')

@section('title', __('school_year.dashboard'))
@section('page-title', __('school_year.dashboard'))

@section('content')
@php
    $yearsUrl = route('admin.school-years.index');
    $yearUrl = $year ? route('admin.school-years.show', $year) : $yearsUrl;
    $setupLinks = [
        'school_year' => $yearsUrl,
        'sections' => $year ? $yearUrl.'#sections' : $yearsUrl,
        'calendar' => $year ? $yearUrl.'#calendar' : $yearsUrl,
        'settings' => route('admin.center-settings.edit'),
        'cdws' => route('admin.users.index', ['role' => 'teacher']),
    ];
@endphp

<div class="mx-auto max-w-6xl space-y-5">
    <x-ui.card>
        <x-ui.page-header :title="__('school_year.active_year')">
            @if($year)
                <x-slot:actions>
                    <x-ui.button size="sm" variant="secondary" :href="$yearUrl">{{ __('school_year.open_year', ['label' => $year->label]) }}</x-ui.button>
                </x-slot:actions>
            @endif
        </x-ui.page-header>
        @if($year)
            <p class="mt-2 text-sm text-kl-ink-muted">{{ __('school_year.dates', ['start' => $year->starts_on, 'end' => $year->ends_on]) }}</p>
            <div class="mt-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
                <x-ui.stat :label="__('school_year.sections')" :value="$sectionCount" />
                <x-ui.stat :label="__('school_year.assigned_cdws')" :value="$assignedCdwCount" />
                <x-ui.stat :label="__('school_year.enrolled_children')" :value="$studentCount" />
                <x-ui.stat :label="__('school_year.pending_requests')" :value="$pendingAccountRequests" />
            </div>
        @else
            <x-ui.alert variant="warning" class="mt-4">{{ __('school_year.no_active') }}</x-ui.alert>
        @endif
    </x-ui.card>

    <x-ui.card>
        <x-ui.page-header :title="__('school_year.setup')" />
        <ol class="mt-3 divide-y divide-kl-border/40">
            @foreach($checklist as $step => $done)
                <li class="flex flex-wrap items-center justify-between gap-2 py-3">
                    <div class="flex flex-wrap items-center gap-2">
                        <x-ui.badge :variant="$done ? 'success' : 'warning'">{{ __($done ? 'school_year.done' : 'school_year.not_done') }}</x-ui.badge>
                        <span class="font-semibold">{{ __('school_year.setup_steps.'.$step) }}</span>
                    </div>
                    <x-ui.button size="sm" variant="secondary" :href="$setupLinks[$step]">{{ __('school_year.setup_links.'.$step) }}</x-ui.button>
                </li>
            @endforeach
        </ol>
    </x-ui.card>

    <x-ui.card>
        <x-ui.page-header :title="__('school_year.quick_links')" />
        <nav class="mt-3 flex flex-wrap gap-2" aria-label="{{ __('school_year.quick_links') }}">
            <x-ui.button size="sm" variant="secondary" :href="route('admin.users.index')">{{ __('nav.manage_users') }}</x-ui.button>
            <x-ui.button size="sm" variant="secondary" :href="route('admin.account-requests.index')">{{ __('nav.account_requests') }}</x-ui.button>
            <x-ui.button size="sm" variant="secondary" :href="route('admin.analytics.index')">{{ __('nav.system_analytics') }}</x-ui.button>
        </nav>
    </x-ui.card>
</div>
@endsection
