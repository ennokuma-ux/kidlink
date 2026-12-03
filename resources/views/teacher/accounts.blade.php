@extends('layouts.teacher')

@section('title', __('teacher.accounts_title'))
@section('page-title', __('teacher.accounts_title'))

@section('content')
<x-ui.card class="mb-4 space-y-4">
    <x-ui.page-header :title="__('teacher.manage_accounts')" :subtitle="__('teacher.manage_accounts_subtitle')">
        <x-slot:actions>
            <x-ui.button variant="secondary" :href="route('children.needs-guardian')">{{ __('records.needs_guardian') }}</x-ui.button>
            <x-ui.button :href="route('teacher.account-requests.create')">{{ __('teacher.request_account') }}</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>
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
                    <x-profiling.field field="section" :label="__('records.section')" :values="$filters" as="select"
                        :options="$sections->mapWithKeys(fn ($name) => [$name => \App\Models\Student::sectionLabel($name)])->all() + ['__none' => __('teacher.unassigned')]" :placeholder="__('records.all_sections')" />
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
<div class="bg-white rounded-xl shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-[#fffbf0]">
                <tr>
                    <th class="px-6 py-4 text-left text-sm font-semibold text-[#182438]">{{ __('teacher.name') }}</th>
                    <th class="px-6 py-4 text-left text-sm font-semibold text-[#182438]">{{ __('teacher.age') }}</th>
                    <th class="px-6 py-4 text-left text-sm font-semibold text-[#182438]">{{ __('teacher.class') }}</th>
                    <th class="px-6 py-4 text-left text-sm font-semibold text-[#182438]">{{ __('enrollment.fields.school_year') }}</th>
                    <th class="px-6 py-4 text-left text-sm font-semibold text-[#182438]">{{ __('student.hand_label') }}</th>
                    <th class="px-6 py-4 text-left text-sm font-semibold text-[#182438]">{{ __('teacher.parent') }}</th>
                    <th class="px-6 py-4 text-left text-sm font-semibold text-[#182438]">{{ __('teacher.enrolled') }}</th>
                    <th class="px-6 py-4 text-center text-sm font-semibold text-[#182438]">{{ __('teacher.status') }}</th>
                    <th class="px-6 py-4 text-center text-sm font-semibold text-[#182438]">{{ __('teacher.actions') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#f1e7cc]">
                @forelse($students as $student)
                <tr class="hover:bg-[#fffbf0] transition">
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
                    <td class="px-6 py-4 text-[#5f6873]">{{ \App\Models\Student::ageLabel($student->age) }}</td>
                    <td class="px-6 py-4">
                        <x-records.label :token="$student->section_token">{{ $student->section_display }}</x-records.label>
                    </td>
                    <td class="px-6 py-4 text-[#5f6873] whitespace-nowrap">{{ $student->academic_year ?? __('profiling.unspecified') }}</td>
                    <td class="px-6 py-4 text-[#5f6873]">{{ $student->handLabel() }}</td>
                    <td class="px-6 py-4 text-[#5f6873]">{{ $student->guardians->pluck('name')->merge($student->parents->pluck('full_name'))->filter()->unique()->implode(', ') ?: __('profiling.unspecified') }}</td>
                    <td class="px-6 py-4 text-[#5f6873]">{{ $student->enrolled_date?->format('Y-m-d') ?? __('profiling.unspecified') }}</td>
                    <td class="px-6 py-4 text-center">
                        <span class="px-3 py-1 rounded-full text-xs font-semibold {{ $student->is_active ? 'bg-[#e6f4c8] text-[#4f7a0f]' : 'bg-[#f1e7cc] text-[#5f6873]' }}">
                            {{ $student->is_active ? __('teacher.active') : __('teacher.inactive') }}
                        </span>
                    </td>
                    <td class="px-6 py-4">
                        <div class="flex items-center justify-center gap-2">
                            <form method="POST" action="{{ route('teacher.accounts.toggle', $student) }}"
                                data-confirm="{{ __('teacher.archive_student_confirm') }} {{ $student->full_name }}?" data-confirm-title="{{ __('teacher.archive_title') }}" data-confirm-yes="{{ __('teacher.archive') }}" data-confirm-no="{{ __('teacher.cancel') }}">
                                @csrf @method('PUT')
                                <button type="submit" title="{{ __('teacher.archive') }}"
                                    class="w-9 h-9 rounded-lg border border-[#f1e7cc] hover:bg-[#fffbf0] transition text-[#1982c4]">
                                    <img src="{{ asset('assets/icons/file-tray-stacked.svg') }}" alt="" class="inline-block h-5 w-5">
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr><td colspan="9" class="px-6 py-12 text-center text-[#6b7280]">{{ __('teacher.no_students_found') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="px-4 pb-3"><x-school-year.pagination :paginator="$students" /></div>
</div>
</div>

<div id="parentsView" @if($tab->value !== 'parents') hidden @endif>
    <div class="bg-white rounded-xl shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-[#fffbf0]">
                    <tr>
                        <th class="px-6 py-4 text-left text-sm font-semibold text-[#182438]">{{ __('teacher.name') }}</th>
                        <th class="px-6 py-4 text-left text-sm font-semibold text-[#182438]">{{ __('teacher.email') }}</th>
                        <th class="px-6 py-4 text-left text-sm font-semibold text-[#182438]">{{ __('teacher.contact') }}</th>
                        <th class="px-6 py-4 text-left text-sm font-semibold text-[#182438]">{{ __('teacher.children') }}</th>
                        <th class="px-6 py-4 text-center text-sm font-semibold text-[#182438]">{{ __('teacher.status') }}</th>
                        <th class="px-6 py-4 text-center text-sm font-semibold text-[#182438]">{{ __('teacher.actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#f1e7cc]">
                    @forelse($activeParents as $parent)
                    <tr class="hover:bg-[#fffbf0] transition">
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 bg-[#1982c4] rounded-full flex items-center justify-center text-white font-bold text-sm">
                                    {{ strtoupper(substr($parent->first_name, 0, 1)) }}{{ strtoupper(substr($parent->last_name, 0, 1)) }}
                                </div>
                                <span class="font-medium text-[#182438]">{{ $parent->full_name }}</span>
                            </div>
                        </td>
                        <td class="px-6 py-4 text-[#5f6873]">{{ $parent->email }}</td>
                        <td class="px-6 py-4 text-[#5f6873]">{{ $parent->contact ?? __('profiling.unspecified') }}</td>
                        <td class="px-6 py-4">
                            @if($parent->children->isEmpty())
                                <span class="text-[#6b7280]">{{ __('profiling.unspecified') }}</span>
                            @else
                                <span class="px-3 py-1 rounded-full text-xs font-semibold bg-[#fff0e6] text-[#ff8555]">
                                    {{ $parent->children->count() }} {{ Str::plural('child', $parent->children->count()) }}
                                </span>
                                <span class="ml-2 text-sm text-[#5f6873]">{{ $parent->children->pluck('name')->implode(', ') }}</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-center">
                            <span class="px-3 py-1 rounded-full text-xs font-semibold {{ $parent->is_active ? 'bg-[#e6f4c8] text-[#4f7a0f]' : 'bg-[#f1e7cc] text-[#5f6873]' }}">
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
                                        class="w-9 h-9 rounded-lg border border-[#f1e7cc] hover:bg-[#fffbf0] transition text-[#1982c4]">
                                        <img src="{{ asset('assets/icons/file-tray-stacked.svg') }}" alt="" class="inline-block h-5 w-5">
                                    </button>
                                </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="6" class="px-6 py-12 text-center text-[#6b7280]">{{ __('teacher.no_parent_accounts_found') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 pb-3"><x-school-year.pagination :paginator="$activeParents" /></div>
    </div>
</div>

<div id="archivedView" @if($tab->value !== 'archived') hidden @endif>
    <div class="bg-white rounded-xl shadow-sm overflow-hidden mb-6">
        <div class="px-6 py-4 bg-[#fffbf0] border-b border-[#f1e7cc]">
            <h3 class="text-sm font-bold text-[#182438]">{{ __('teacher.archived_students') }}</h3>
            <p class="text-xs text-[#5f6873] mt-0.5">{{ __('teacher.archived_students_desc') }}</p>
        </div>
    <div class="overflow-auto max-h-[26rem]">
            <table class="w-full">
                <thead class="bg-[#fffbf0] sticky top-0 z-10 shadow-[0_1px_0_#f1e7cc]">
                    <tr>
                        <th class="px-6 py-4 text-left text-sm font-semibold text-[#182438]">{{ __('teacher.name') }}</th>
                        <th class="px-6 py-4 text-left text-sm font-semibold text-[#182438]">{{ __('teacher.class') }}</th>
                        <th class="px-6 py-4 text-left text-sm font-semibold text-[#182438]">{{ __('enrollment.fields.school_year') }}</th>
                        <th class="px-6 py-4 text-left text-sm font-semibold text-[#182438]">{{ __('student.hand_label') }}</th>
                        <th class="px-6 py-4 text-left text-sm font-semibold text-[#182438]">{{ __('teacher.parent') }}</th>
                        <th class="px-6 py-4 text-left text-sm font-semibold text-[#182438]">{{ __('teacher.enrolled') }}</th>
                        <th class="px-6 py-4 text-center text-sm font-semibold text-[#182438]">{{ __('teacher.status') }}</th>
                        <th class="px-6 py-4 text-center text-sm font-semibold text-[#182438]">{{ __('teacher.actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#f1e7cc]">
                    @forelse($archivedStudents as $student)
                    <tr class="hover:bg-[#fffbf0] transition">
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
                        <td class="px-6 py-4 text-[#5f6873]"><x-records.label :token="$student->section_token">{{ $student->section_display }}</x-records.label></td>
                        <td class="px-6 py-4 text-[#5f6873] whitespace-nowrap">{{ $student->academic_year ?? __('profiling.unspecified') }}</td>
                        <td class="px-6 py-4 text-[#5f6873]">{{ $student->handLabel() }}</td>
                        <td class="px-6 py-4 text-[#5f6873]">{{ $student->guardians->pluck('name')->merge($student->parents->pluck('full_name'))->filter()->unique()->implode(', ') ?: __('profiling.unspecified') }}</td>
                        <td class="px-6 py-4 text-[#5f6873]">{{ $student->enrolled_date?->format('Y-m-d') ?? __('profiling.unspecified') }}</td>
                        <td class="px-6 py-4 text-center">
                            <span class="px-3 py-1 rounded-full text-xs font-semibold bg-[#f1e7cc] text-[#5f6873]">{{ __('teacher.archived_badge') }}</span>
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex items-center justify-center">
                                <form method="POST" action="{{ route('teacher.accounts.toggle', $student) }}">
                                    @csrf @method('PUT')
                                    <button type="submit" title="{{ __('teacher.restore') }}"
                                        class="w-9 h-9 rounded-lg border border-[#f1e7cc] hover:bg-[#fffbf0] transition text-[#6fa51c]">
                                        ▶
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="8" class="px-6 py-12 text-center text-[#6b7280]">{{ __('teacher.no_archived_students') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 pb-3"><x-school-year.pagination :paginator="$archivedStudents" /></div>
    </div>

    <div class="bg-white rounded-xl shadow-sm overflow-hidden">
        <div class="px-6 py-4 bg-[#fffbf0] border-b border-[#f1e7cc]">
            <h3 class="text-sm font-bold text-[#182438]">{{ __('teacher.archived_parent_accounts') }}</h3>
            <p class="text-xs text-[#5f6873] mt-0.5">{{ __('teacher.archived_parent_accounts_desc') }}</p>
        </div>
        <div class="overflow-auto max-h-[26rem]">
            <table class="w-full">
                <thead class="bg-[#fffbf0] sticky top-0 z-10 shadow-[0_1px_0_#f1e7cc]">
                    <tr>
                        <th class="px-6 py-4 text-left text-sm font-semibold text-[#182438]">{{ __('teacher.name') }}</th>
                        <th class="px-6 py-4 text-left text-sm font-semibold text-[#182438]">{{ __('teacher.email') }}</th>
                        <th class="px-6 py-4 text-left text-sm font-semibold text-[#182438]">{{ __('teacher.children') }}</th>
                        <th class="px-6 py-4 text-center text-sm font-semibold text-[#182438]">{{ __('teacher.status') }}</th>
                        <th class="px-6 py-4 text-center text-sm font-semibold text-[#182438]">{{ __('teacher.actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#f1e7cc]">
                    @forelse($archivedParents as $parent)
                    <tr class="hover:bg-[#fffbf0] transition">
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 bg-[#c9ced6] rounded-full flex items-center justify-center text-white font-bold text-sm">
                                    {{ strtoupper(substr($parent->first_name, 0, 1)) }}{{ strtoupper(substr($parent->last_name, 0, 1)) }}
                                </div>
                                <span class="font-medium text-[#5f6873]">{{ $parent->full_name }}</span>
                            </div>
                        </td>
                        <td class="px-6 py-4 text-[#5f6873]">{{ $parent->email }}</td>
                        <td class="px-6 py-4 text-[#5f6873]">
                            {{ $parent->children->isEmpty() ? __('profiling.unspecified') : $parent->children->count() . ' ' . Str::plural('child', $parent->children->count()) }}
                        </td>
                        <td class="px-6 py-4 text-center">
                            <span class="px-3 py-1 rounded-full text-xs font-semibold bg-[#f1e7cc] text-[#5f6873]">{{ __('teacher.archived_badge') }}</span>
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex items-center justify-center">
                                @if($parent->has_other_children)
                                    <span class="text-xs text-kl-ink-muted">{{ __('hardening.shared_parent_status') }}</span>
                                @else
                                <form method="POST" action="{{ route('teacher.accounts.parent.toggle', $parent) }}">
                                    @csrf @method('PUT')
                                    <button type="submit" title="{{ __('teacher.restore') }}"
                                        class="w-9 h-9 rounded-lg border border-[#f1e7cc] hover:bg-[#fffbf0] transition text-[#6fa51c]">
                                        ▶
                                    </button>
                                </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="5" class="px-6 py-12 text-center text-[#6b7280]">{{ __('teacher.no_archived_parent_accounts') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 pb-3"><x-school-year.pagination :paginator="$archivedParents" /></div>
    </div>
</div>

@include('teacher.partials.account-requests-list')

@endsection
