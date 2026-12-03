@extends('layouts.admin')

@section('title', __('eccd_checklist.staff_overview'))
@section('page-title', __('eccd_checklist.staff_overview'))

@section('content')
<div class="mx-auto max-w-6xl space-y-5">
    <x-ui.page-header :title="$section?->display_name ?? __('eccd_checklist.staff_overview')" :subtitle="__('eccd_checklist.overview_help')">
        @if($section)
            <x-slot:actions><x-ui.button variant="secondary" :href="route('admin.eccd.index')">{{ __('eccd_checklist.sections') }}</x-ui.button></x-slot:actions>
        @endif
    </x-ui.page-header>

    @if(!$year)
        <x-ui.alert variant="warning">{{ __('eccd_checklist.no_active_year') }}</x-ui.alert>
    @elseif($section)
        <x-ui.card>
            <div class="overflow-x-auto">
                <x-ui.table :caption="__('eccd_checklist.staff_overview')" :is-empty="$roster->isEmpty()"
                    :columns="[__('profiling.child_profile'), __('eccd_checklist.instrument'), __('eccd_checklist.status'), __('eccd_checklist.due_by'), __('eccd_checklist.referral_status')]">
                    <x-slot:empty><x-ui.empty-state :message="__('eccd_checklist.no_enrollments')" /></x-slot:empty>
                    @foreach($roster as $entry)
                        <tr>
                            <x-ui.table-cell :label="__('profiling.child_profile')">
                                <a href="{{ route('children.eccd', $entry['student']) }}" class="kl-focus flex items-center gap-2 font-semibold underline">
                                    <x-ui.avatar :student="$entry['student']" />{{ $entry['student']->name }}
                                </a>
                            </x-ui.table-cell>
                            <x-ui.table-cell :label="__('eccd_checklist.instrument')">{{ $entry['instrument']?->label() }}</x-ui.table-cell>
                            <x-ui.table-cell :label="__('eccd_checklist.status')">
                                <x-ui.badge :variant="match ($entry['status']) {
                                    \App\Modules\Eccd\Enums\DueStatus::Overdue => 'danger',
                                    \App\Modules\Eccd\Enums\DueStatus::Due => 'warning',
                                    \App\Modules\Eccd\Enums\DueStatus::Current => 'success',
                                    default => 'neutral',
                                }">{{ $entry['status']->label() }}</x-ui.badge>
                                @if($entry['missedWindow'])
                                    <p class="mt-1 text-xs text-kl-ink-muted">{{ __('eccd_checklist.missed_window') }}</p>
                                @endif
                            </x-ui.table-cell>
                            <x-ui.table-cell :label="__('eccd_checklist.due_by')">{{ $entry['dueBy']?->toDateString() }}</x-ui.table-cell>
                            <x-ui.table-cell :label="__('eccd_checklist.referral_status')">
                                @if($entry['referral'])
                                    <x-ui.button size="sm" variant="danger" :href="route('eccd.evaluations.results', $entry['referral'])">{{ __('eccd_checklist.referral') }}</x-ui.button>
                                @endif
                            </x-ui.table-cell>
                        </tr>
                    @endforeach
                </x-ui.table>
            </div>
            <x-school-year.pagination :paginator="$roster" />
        </x-ui.card>
    @else
        <x-ui.card>
            <ul class="divide-y divide-kl-border/40">
                @forelse($sections as $entry)
                    <li class="flex flex-wrap items-center justify-between gap-2 py-3">
                        <span class="font-semibold">{{ $entry->name }}</span>
                        <x-ui.button size="sm" variant="secondary" :href="route('admin.eccd.section', $entry)">{{ __('eccd_checklist.select_section') }}</x-ui.button>
                    </li>
                @empty
                    <li><x-ui.empty-state :message="__('eccd_checklist.no_sections')" /></li>
                @endforelse
            </ul>
            <x-school-year.pagination :paginator="$sections" />
        </x-ui.card>
    @endif
</div>
@endsection
