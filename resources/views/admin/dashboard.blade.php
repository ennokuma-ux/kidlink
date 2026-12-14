@extends('layouts.admin')

@section('title', __('school_year.dashboard'))
@section('page-title', __('school_year.dashboard'))
@section('page-subtitle', __('admin_revision.dashboard_sub'))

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
    $attendanceColumns = [__('attendance.child'), __('school_year.sections'), __('admin_revision.requested_change'), __('attendance.status')];
    $recorded = $todayAttendance['recorded'];
    $attended = $todayAttendance['attended'];
    $attendanceRate = $recorded ? __('design.progress_percent', ['value' => round(100 * $attended / $recorded, 1)]) : __('design.not_available');
@endphp

<div class="space-y-7">
    @unless($year)
        <x-ui.alert variant="warning">{{ __('school_year.no_active') }}</x-ui.alert>
    @endunless
    <x-ui.card :title="__('admin_revision.setup_checklist')">
        <x-slot:actions>
            <x-ui.badge variant="info">{{ __('admin_revision.setup_complete', ['done' => count(array_filter($checklist)), 'total' => count($checklist)]) }}</x-ui.badge>
        </x-slot:actions>
        <ol class="grid gap-2 sm:grid-cols-2 xl:grid-cols-5">
            @foreach($checklist as $step => $done)
                <li>
                    <x-ui.tile :title="__('school_year.setup_steps.'.$step)" :href="$setupLinks[$step]"
                        :variant="$done ? 'success' : 'warning'" :icon="$done ? 'checkmark-circle' : 'flag'" class="h-full">
                        <p class="mt-1 text-sm">{{ __('school_year.setup_links.'.$step) }}</p>
                        <span class="sr-only">{{ __($done ? 'school_year.done' : 'school_year.not_done') }}</span>
                    </x-ui.tile>
                </li>
            @endforeach
        </ol>
    </x-ui.card>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat :label="__('admin_revision.enrolled_children')" :value="$enrolledCount"
            :subtitle="trans_choice('admin_revision.section_count', $sectionCount)" icon="people" />
        <x-ui.stat :label="__('admin_revision.campus_attendance')" :value="$attendanceRate" :suffix="$attended.' / '.$recorded"
            :subtitle="__('admin_revision.today')" icon="calendar" variant="success" />
        <x-ui.stat :label="__('admin_revision.corrections_queue')" :value="$pendingCorrectionCount" icon="clipboard" variant="warning">
            <x-slot:badge>{{ __('attendance.corrections.pending') }}</x-slot:badge>
        </x-ui.stat>
        <x-ui.stat :label="__('admin_revision.pending_recommendations')" :value="$pendingRecommendationCount" icon="lightbulb" variant="violet">
            <x-slot:badge>{{ trans_choice('admin_revision.active_rules', $activeRuleCount) }}</x-slot:badge>
        </x-ui.stat>
    </div>

    <div class="grid items-start gap-6 xl:grid-cols-[3fr_2fr]">
        <x-ui.card :title="__('attendance.corrections_title')">
            <x-slot:actions>
                <x-ui.button variant="secondary" size="sm" :href="route('admin.attendance.corrections.index', ['status' => 'pending'])">{{ __('admin_revision.view_all') }}</x-ui.button>
            </x-slot:actions>
            <x-ui.table :columns="$attendanceColumns" :caption="__('attendance.corrections_title')" :is-empty="$recentCorrections->isEmpty()">
                <x-slot:empty><x-ui.empty-state :message="__('attendance.empty_queue')" /></x-slot:empty>
                @foreach($recentCorrections as $correction)
                    <tr role="row">
                        <x-ui.table-cell :label="$attendanceColumns[0]">{{ $correction->attendance->student->name }}</x-ui.table-cell>
                        <x-ui.table-cell :label="$attendanceColumns[1]">{{ $correction->attendance->sheet?->section?->display_name ?? __('attendance.legacy') }}</x-ui.table-cell>
                        <x-ui.table-cell :label="$attendanceColumns[2]" class="font-mono">@include('attendance.partials.change-label')</x-ui.table-cell>
                        <x-ui.table-cell :label="$attendanceColumns[3]"><x-ui.badge variant="warning">{{ $correction->status->label() }}</x-ui.badge></x-ui.table-cell>
                    </tr>
                @endforeach
            </x-ui.table>
        </x-ui.card>
        <x-ui.card :title="__('admin_revision.rules_recommendations')" class="space-y-3">
            @forelse($topRules as $group)
                <x-ui.tile :title="\App\Modules\Expert\Services\RuleText::localized($group['rule']->name)" :variant="$group['high'] ? 'danger' : 'violet'"
                    :href="route('admin.recommendations.index', ['rule' => $group['rule']->code])">
                    <p class="mt-1 font-mono text-sm">{{ $group['rule']->code }} &middot; {{ trans_choice('admin_revision.child_count', $group['children']) }}</p>
                </x-ui.tile>
            @empty
                <p class="text-sm text-kl-ink-muted">{{ __('admin_revision.no_pending_recommendations') }}</p>
            @endforelse
        </x-ui.card>
        <x-ui.card :title="__('nav.system_analytics')" :subtitle="__('admin_revision.section_attendance')" class="space-y-4">
            <x-slot:actions><x-ui.badge variant="info">{{ __('admin_revision.this_week') }}</x-ui.badge></x-slot:actions>
            @forelse($weeklyAttendance as $section)
                <x-ui.progress :label="$section->display_name" :value="$section->attended" :max="$section->recorded" :color="$section->color_token" />
            @empty
                <p class="text-sm text-kl-ink-muted">{{ __('admin_revision.no_attendance') }}</p>
            @endforelse
        </x-ui.card>
        <x-ui.card :title="__('admin_revision.recent_audit')">
            <x-slot:actions>
                <x-ui.button variant="ghost" size="sm" :href="route('admin.audit-logs.index')">{{ __('admin_revision.latest') }}</x-ui.button>
            </x-slot:actions>
            <ul class="divide-y divide-kl-border-soft">
                @forelse($recentAudit as $entry)
                    <li class="py-2.5">
                        <div class="flex flex-wrap items-baseline justify-between gap-x-2">
                            <p class="font-semibold">{{ __('audit.actions.'.$entry->action->value) }}</p>
                            <time datetime="{{ $entry->created_at->toIso8601String() }}" class="font-mono text-sm text-kl-ink-muted">{{ $entry->created_at->format('M j, H:i') }}</time>
                        </div>
                        <p class="text-sm text-kl-ink-muted">{{ $entry->actor?->full_name ?? __('audit.unknown_user') }} &middot; {{ __('admin_revision.module_'.$entry->action->module()) }}</p>
                    </li>
                @empty
                    <li class="text-sm text-kl-ink-muted">{{ __('audit.empty') }}</li>
                @endforelse
            </ul>
        </x-ui.card>
    </div>

    <x-ui.card :title="__('school_year.quick_links')">
        @if($year)
            <div class="mb-4 flex flex-wrap items-center gap-3">
                <x-ui.badge variant="success">{{ __('school_year.active_year') }}</x-ui.badge>
                <p class="text-sm text-kl-ink-muted">{{ __('school_year.dates', ['start' => $year->starts_on, 'end' => $year->ends_on]) }}</p>
                <p class="text-sm text-kl-ink-muted">{{ __('school_year.assigned_cdws') }} <span class="font-mono">{{ $assignedCdwCount }}</span></p>
                <p class="text-sm text-kl-ink-muted">{{ __('school_year.pending_requests') }} <span class="font-mono">{{ $pendingAccountRequests }}</span></p>
            </div>
        @endif
        <nav class="flex flex-wrap gap-2" aria-label="{{ __('school_year.quick_links') }}">
            @if($year)
                <x-ui.button size="sm" variant="secondary" :href="$yearUrl">{{ __('school_year.open_year', ['label' => $year->label]) }}</x-ui.button>
            @endif
            <x-ui.button size="sm" variant="secondary" :href="route('admin.users.index')">{{ __('nav.manage_users') }}</x-ui.button>
            <x-ui.button size="sm" variant="secondary" :href="route('admin.account-requests.index')">{{ __('nav.account_requests') }}</x-ui.button>
            <x-ui.button size="sm" variant="secondary" :href="route('admin.analytics.index')">{{ __('nav.system_analytics') }}</x-ui.button>
        </nav>
    </x-ui.card>
</div>
@endsection
