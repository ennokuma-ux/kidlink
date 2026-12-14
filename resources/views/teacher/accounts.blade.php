@extends('layouts.teacher')

@section('title', __('teacher.accounts_title'))
@section('page-title', __('teacher.accounts_title'))
@section('page-subtitle', __('teacher.manage_accounts_subtitle'))

@section('content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div class="flex flex-wrap gap-2">
        <x-ui.badge variant="success">{{ trans_choice('cdw.active_parents', $activeParentCount) }}</x-ui.badge>
        <x-ui.badge variant="warning">{{ trans_choice('cdw.pending_requests', $pendingParentCount) }}</x-ui.badge>
    </div>
    <div class="flex flex-wrap gap-2">
        <x-ui.button variant="secondary" :href="route('children.needs-guardian')">{{ __('records.needs_guardian') }}</x-ui.button>
        <x-ui.button :href="route('teacher.account-requests.create', ['role' => 'parent'])"><x-icon name="mail" class="size-4" />{{ __('cdw.request_parent') }}</x-ui.button>
    </div>
</div>
<x-ui.card class="mb-6 space-y-4">
    <nav class="flex flex-wrap gap-2" aria-label="{{ __('teacher.manage_accounts') }}">
        @foreach(\App\Modules\Profiling\Enums\AccountsTab::cases() as $accountTab)
            <x-ui.button size="sm" :variant="$tab === $accountTab ? 'primary' : 'secondary'"
                :id="'view'.ucfirst($accountTab->value).'Btn'" :href="route('teacher.accounts.index', ['view' => $accountTab->value])"
                :aria-current="$tab === $accountTab ? 'page' : null">
                {{ __($accountTab->value === 'requests' ? 'teacher.requests_tab' : 'teacher.'.$accountTab->value) }}
                @if($accountTab->value === 'requests' && $requestCounts['pending'] > 0)
                    <x-ui.badge variant="warning">{{ $requestCounts['pending'] }}</x-ui.badge>
                @endif
            </x-ui.button>
        @endforeach
    </nav>
    <form method="GET" action="{{ route('teacher.accounts.index') }}" class="space-y-3">
        <input type="hidden" name="view" value="{{ $tab->value }}">
        <div class="grid items-end gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <x-ui.field name="q" type="search" :label="__('teacher.search_accounts')" :value="$filters['q'] ?? ''" />
            @if($tab->value !== 'requests')
                <x-records.filters :sections="$sectionChoices" :section-field="$sectionChoices->isNotEmpty()" />
                @if($sectionChoices->isEmpty())
                    @php
                        $legacySections = $sections->mapWithKeys(
                            // Preserves choices from stored class labels when no section has been assigned.
                            fn (string $name) => [$name => \App\Models\Student::sectionLabel($name)])->all();
                    @endphp
                    <x-profiling.field field="section" :label="__('records.section')" :values="$filters" as="select"
                        :options="$legacySections + ['__none' => __('teacher.unassigned')]" :placeholder="__('records.all_sections')" />
                @endif
            @endif
            @if($tab->value === 'students')
                <x-profiling.field field="year" :label="__('enrollment.fields.school_year')" :values="$filters" />
                <x-profiling.field field="age" :label="__('teacher.age')" :values="$filters" type="number" min="0" :max="config('kidlink.profiling.account_age_filter_limit')" />
                <x-profiling.field field="hand" :label="__('student.hand_label')" :values="$filters" as="select"
                    :options="\App\Modules\Profiling\Enums\Handedness::cases()" :placeholder="__('profiling.all')" />
                <x-profiling.field field="parent" :label="__('teacher.parent')" :values="$filters" as="select"
                    :options="[1 => __('profiling.parent_linked'), 0 => __('profiling.parent_unlinked')]" :placeholder="__('profiling.all')" />
                <x-profiling.field field="sort" :label="__('profiling.sort_by')" :values="$filters" as="select"
                    :options="\App\Modules\Profiling\Enums\StudentAccountSort::cases()" :placeholder="__('profiling.account_sort.newest')" />
            @endif
        </div>
        <div class="flex flex-wrap gap-2">
            <x-ui.button type="submit" size="sm" variant="secondary">{{ __('enrollment.filter') }}</x-ui.button>
            <x-ui.button size="sm" variant="secondary" :href="route('teacher.accounts.index', ['view' => $tab->value])">{{ __('profiling.clear_filters') }}</x-ui.button>
        </div>
    </form>
</x-ui.card>

<div id="studentsView" @if($tab->value !== 'students') hidden @endif>
    @include('teacher.partials.learner-accounts')
</div>

<div id="parentsView" @if($tab->value !== 'parents') hidden @endif>
    <div class="bg-kl-surface rounded-3xl border border-kl-border-soft overflow-hidden">
    <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-kl-surface-muted">
                    <tr>
                        <th class="px-6 py-4 text-left text-sm font-semibold text-kl-ink">{{ __('teacher.name') }}</th>
                        <th class="px-6 py-4 text-left text-sm font-semibold text-kl-ink">{{ __('teacher.email') }}</th>
                        <th class="px-6 py-4 text-left text-sm font-semibold text-kl-ink">{{ __('teacher.contact') }}</th>
                        <th class="px-6 py-4 text-left text-sm font-semibold text-kl-ink">{{ __('teacher.children') }}</th>
                        <th class="px-6 py-4 text-center text-sm font-semibold text-kl-ink">{{ __('teacher.status') }}</th>
                        <th class="px-6 py-4 text-center text-sm font-semibold text-kl-ink">{{ __('teacher.actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-kl-border-soft">
                    @forelse($activeParents as $parent)
                    <tr class="hover:bg-kl-surface-muted transition">
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 bg-kl-primary rounded-full flex items-center justify-center text-kl-on-primary font-bold text-sm">
                                    {{ strtoupper(substr($parent->first_name, 0, 1)) }}{{ strtoupper(substr($parent->last_name, 0, 1)) }}
                                </div>
                                <span class="font-medium text-kl-ink">{{ $parent->full_name }}</span>
                            </div>
                        </td>
                        <td class="px-6 py-4 text-kl-ink-muted">{{ $parent->email }}</td>
                        <td class="px-6 py-4 text-kl-ink-muted">{{ $parent->contact ?? __('profiling.unspecified') }}</td>
                        <td class="px-6 py-4">
                            @if($parent->children->isEmpty())
                                <span class="text-kl-ink-muted">{{ __('profiling.unspecified') }}</span>
                            @else
                                <span class="px-3 py-1 rounded-full text-xs font-semibold bg-kl-warning-container text-kl-primary">
                                    {{ trans_choice('cdw.children_count', $parent->children->count()) }}
                                </span>
                                <span class="ml-2 text-sm text-kl-ink-muted">{{ $parent->children->pluck('name')->implode(', ') }}</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-center">
                            <span class="px-3 py-1 rounded-full text-xs font-semibold {{ $parent->is_active ? 'bg-kl-success-container text-kl-on-success-container' : 'bg-kl-border-soft text-kl-ink-muted' }}">
                                {{ $parent->is_active ? __('teacher.active') : __('teacher.inactive') }}
                            </span>
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex items-center justify-center gap-2">
                                @if($parent->has_other_children)
                                    <span class="text-xs text-kl-ink-muted">{{ __('hardening.shared_parent_status') }}</span>
                                @else
                                <form method="POST" action="{{ route('teacher.accounts.parent.toggle', $parent) }}"
                                    data-confirm="{{ __('teacher.archive_parent_confirm') }} {{ $parent->full_name }}?" data-confirm-title="{{ __('teacher.archive_title') }}" data-confirm-yes="{{ __('teacher.archive') }}" data-confirm-no="{{ __('teacher.cancel') }}">
                                    @csrf @method('PUT')
                                    <button type="submit" title="{{ __('teacher.archive') }}"
                                        class="kl-button rounded-full border border-kl-border-soft px-3 hover:bg-kl-surface-muted transition text-kl-primary">
                                        <img src="{{ asset('assets/icons/file-tray-stacked.svg') }}" alt="" class="inline-block h-5 w-5">
                                    </button>
                                </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="6" class="px-6 py-12 text-center text-kl-ink-muted">{{ __('teacher.no_parent_accounts_found') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 pb-3"><x-school-year.pagination :paginator="$activeParents" /></div>
    </div>
</div>

<div id="archivedView" @if($tab->value !== 'archived') hidden @endif>
    <div class="bg-kl-surface rounded-3xl border border-kl-border-soft overflow-hidden mb-6">
        <div class="px-6 py-4 bg-kl-surface-muted border-b border-kl-border-soft">
            <h3 class="text-sm font-bold text-kl-ink">{{ __('teacher.archived_students') }}</h3>
            <p class="text-xs text-kl-ink-muted mt-0.5">{{ __('teacher.archived_students_desc') }}</p>
        </div>
    <div class="overflow-auto max-h-[26rem]">
            <table class="w-full">
                <thead class="bg-kl-surface-muted sticky top-0 z-10 border-b border-kl-border-soft">
                    <tr>
                        <th class="px-6 py-4 text-left text-sm font-semibold text-kl-ink">{{ __('teacher.name') }}</th>
                        <th class="px-6 py-4 text-left text-sm font-semibold text-kl-ink">{{ __('teacher.class') }}</th>
                        <th class="px-6 py-4 text-left text-sm font-semibold text-kl-ink">{{ __('enrollment.fields.school_year') }}</th>
                        <th class="px-6 py-4 text-left text-sm font-semibold text-kl-ink">{{ __('student.hand_label') }}</th>
                        <th class="px-6 py-4 text-left text-sm font-semibold text-kl-ink">{{ __('teacher.parent') }}</th>
                        <th class="px-6 py-4 text-left text-sm font-semibold text-kl-ink">{{ __('teacher.enrolled') }}</th>
                        <th class="px-6 py-4 text-center text-sm font-semibold text-kl-ink">{{ __('teacher.status') }}</th>
                        <th class="px-6 py-4 text-center text-sm font-semibold text-kl-ink">{{ __('teacher.actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-kl-border-soft">
                    @forelse($archivedStudents as $student)
                    <tr class="hover:bg-kl-surface-muted transition">
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-3">
                                <x-ui.avatar :student="$student" :mascot-only="! $student->teacher_id" />
                            @if($student->teacher_id)
                                <a class="kl-focus break-words font-medium text-kl-primary underline decoration-kl-accent underline-offset-4"
                                    href="{{ route('children.show', $student) }}">{{ $student->name }}</a>
                            @else
                                <span class="font-medium text-kl-ink">{{ $student->name }}</span>
                            @endif
                            </div>
                        </td>
                        <td class="px-6 py-4 text-kl-ink-muted"><x-records.label :token="$student->section_token">{{ $student->section_display }}</x-records.label></td>
                        <td class="px-6 py-4 text-kl-ink-muted whitespace-nowrap">{{ $student->academic_year ?? __('profiling.unspecified') }}</td>
                        <td class="px-6 py-4 text-kl-ink-muted">{{ $student->handLabel() }}</td>
                        <td class="px-6 py-4 text-kl-ink-muted">{{ $student->guardians->pluck('name')->merge($student->parents->pluck('full_name'))->filter()->unique()->implode(', ') ?: __('profiling.unspecified') }}</td>
                        <td class="px-6 py-4 text-kl-ink-muted">{{ $student->enrolled_date?->format('Y-m-d') ?? __('profiling.unspecified') }}</td>
                        <td class="px-6 py-4 text-center">
                            <span class="px-3 py-1 rounded-full text-xs font-semibold bg-kl-border-soft text-kl-ink-muted">{{ __('teacher.archived_badge') }}</span>
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex items-center justify-center">
                                <form method="POST" action="{{ route('teacher.accounts.toggle', $student) }}">
                                    @csrf @method('PUT')
                                    <button type="submit" title="{{ __('teacher.restore') }}"
                                        class="kl-button rounded-full border border-kl-border-soft px-3 hover:bg-kl-surface-muted transition text-kl-success">
                                        {{ __('teacher.restore') }}
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="8" class="px-6 py-12 text-center text-kl-ink-muted">{{ __('teacher.no_archived_students') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 pb-3"><x-school-year.pagination :paginator="$archivedStudents" /></div>
    </div>

    <div class="bg-kl-surface rounded-3xl border border-kl-border-soft overflow-hidden">
        <div class="px-6 py-4 bg-kl-surface-muted border-b border-kl-border-soft">
            <h3 class="text-sm font-bold text-kl-ink">{{ __('teacher.archived_parent_accounts') }}</h3>
            <p class="text-xs text-kl-ink-muted mt-0.5">{{ __('teacher.archived_parent_accounts_desc') }}</p>
        </div>
        <div class="overflow-auto max-h-[26rem]">
            <table class="w-full">
                <thead class="bg-kl-surface-muted sticky top-0 z-10 border-b border-kl-border-soft">
                    <tr>
                        <th class="px-6 py-4 text-left text-sm font-semibold text-kl-ink">{{ __('teacher.name') }}</th>
                        <th class="px-6 py-4 text-left text-sm font-semibold text-kl-ink">{{ __('teacher.email') }}</th>
                        <th class="px-6 py-4 text-left text-sm font-semibold text-kl-ink">{{ __('teacher.children') }}</th>
                        <th class="px-6 py-4 text-center text-sm font-semibold text-kl-ink">{{ __('teacher.status') }}</th>
                        <th class="px-6 py-4 text-center text-sm font-semibold text-kl-ink">{{ __('teacher.actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-kl-border-soft">
                    @forelse($archivedParents as $parent)
                    <tr class="hover:bg-kl-surface-muted transition">
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 bg-kl-ink-muted rounded-full flex items-center justify-center text-kl-on-primary font-bold text-sm">
                                    {{ strtoupper(substr($parent->first_name, 0, 1)) }}{{ strtoupper(substr($parent->last_name, 0, 1)) }}
                                </div>
                                <span class="font-medium text-kl-ink-muted">{{ $parent->full_name }}</span>
                            </div>
                        </td>
                        <td class="px-6 py-4 text-kl-ink-muted">{{ $parent->email }}</td>
                        <td class="px-6 py-4 text-kl-ink-muted">
                            {{ $parent->children->isEmpty() ? __('profiling.unspecified') : $parent->children->count() . ' ' . Str::plural('child', $parent->children->count()) }}
                        </td>
                        <td class="px-6 py-4 text-center">
                            <span class="px-3 py-1 rounded-full text-xs font-semibold bg-kl-border-soft text-kl-ink-muted">{{ __('teacher.archived_badge') }}</span>
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex items-center justify-center">
                                @if($parent->has_other_children)
                                    <span class="text-xs text-kl-ink-muted">{{ __('hardening.shared_parent_status') }}</span>
                                @else
                                <form method="POST" action="{{ route('teacher.accounts.parent.toggle', $parent) }}">
                                    @csrf @method('PUT')
                                    <button type="submit" title="{{ __('teacher.restore') }}"
                                        class="kl-button rounded-full border border-kl-border-soft px-3 hover:bg-kl-surface-muted transition text-kl-success">
                                        {{ __('teacher.restore') }}
                                    </button>
                                </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="5" class="px-6 py-12 text-center text-kl-ink-muted">{{ __('teacher.no_archived_parent_accounts') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 pb-3"><x-school-year.pagination :paginator="$archivedParents" /></div>
    </div>
</div>

@include('teacher.partials.account-requests-list')

@endsection
