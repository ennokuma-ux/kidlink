@extends('layouts.admin')

@section('title', __('admin_ui.manage_users'))
@section('page-title', __('admin_ui.manage_accounts'))

@section('content')
@php
    $accountView = request('view') === 'archived' ? 'archived' : 'active';
    $submittedAccount = old();
    $accountFields = array_diff_key($submittedAccount, array_filter($submittedAccount, 'is_array'));
@endphp
<style>
    input.password-entry::-ms-reveal,
    input.password-entry::-ms-clear,
    input.password-entry::-webkit-credentials-auto-fill-button {
        display: none !important;
        visibility: hidden !important;
        pointer-events: none !important;
    }
</style>
@if(session('generated_credentials'))
<div id="generatedCredentials" class="bg-white rounded-xl shadow-sm p-6 mb-6 border-l-4 border-[#ff8555]">
    <div class="flex items-start justify-between gap-4">
        <div class="min-w-0">
            @if((session('generated_credentials')['role'] ?? null) === 'parent')
                <h2 class="text-lg font-bold text-[#182438]">{{ __('hardening.parent_login_created') }}</h2>
                <p class="text-sm text-[#5f6873] mt-1">{{ __('hardening.parent_credentials_help') }}</p>
            @else
                <h2 class="text-lg font-bold text-[#182438]">{{ __('admin_ui.student_login_created') }}</h2>
                <p class="text-sm text-[#5f6873] mt-1">{{ __('admin_ui.student_login_created_description') }}</p>
            @endif
            <div class="flex flex-wrap items-center gap-3 mt-4">
                <code class="px-3 py-2 bg-[#fdf3d6] rounded-lg text-sm text-[#182438]">{{ session('generated_credentials')['email'] }}</code>
                <code class="px-3 py-2 bg-[#fdf3d6] rounded-lg text-sm font-semibold text-[#182438]">{{ session('generated_credentials')['password'] }}</code>
                <button type="button" onclick="navigator.clipboard.writeText(@js(__('admin_ui.email_label') . ': ' . session('generated_credentials')['email'] . PHP_EOL . __('admin_ui.password_label') . ': ' . session('generated_credentials')['password']))"
                    class="px-4 py-2 border border-[#f1e7cc] rounded-lg text-sm text-[#5f6873] hover:bg-[#fffbf0] transition">{{ __('admin_ui.copy') }}</button>
            </div>
        </div>
        <button type="button" onclick="this.closest('#generatedCredentials').remove()"
            class="text-[#6b7280] hover:text-[#5f6873] text-2xl leading-none">&times;</button>
    </div>
</div>
@endif
<div class="bg-white rounded-xl shadow-sm p-6 mb-6">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h2 class="text-xl font-bold text-[#182438]">{{ __('admin_ui.all_accounts') }}</h2>
            <p class="text-sm text-[#5f6873] mt-1">{{ __('admin_ui.create_manage_teachers_parents') }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-3 self-start md:self-auto">
            <div class="flex flex-wrap items-center gap-1 bg-[#fdf3d6] rounded-lg p-1 w-full sm:w-auto">
                <button type="button" id="viewActiveBtn" onclick="switchView('active')"
                    class="px-3 sm:px-5 py-2 rounded-md text-sm font-semibold transition {{ $accountView === 'active' ? 'bg-[#ff8555] text-white' : 'text-[#5f6873] hover:text-[#182438]' }}">
                    {{ __('admin_ui.active') }}
                </button>
                <button type="button" id="viewArchivedBtn" onclick="switchView('archived')"
                    class="px-3 sm:px-5 py-2 rounded-md text-sm font-semibold transition {{ $accountView === 'archived' ? 'bg-[#ff8555] text-white' : 'text-[#5f6873] hover:text-[#182438]' }}">
                    {{ __('admin_ui.archived') }}
                    @if($archivedUsers->total() > 0)
                        <span class="ml-1.5 px-1.5 py-0.5 rounded-full bg-[#f1e7cc] text-[#5f6873] text-xs">{{ $archivedUsers->total() }}</span>
                    @endif
                </button>
            </div>
            @php
                try { $pendingApprovals = \App\Models\AccountRequest::where('status', 'pending')->count(); } catch (\Throwable $e) { $pendingApprovals = 0; }
            @endphp
            <a href="{{ route('admin.account-requests.index') }}" class="inline-flex items-center gap-2 border border-[#f1e7cc] hover:bg-[#fffbf0] text-[#182438] px-5 py-2.5 rounded-lg transition font-medium">
                {{ __('admin_ui.pending_approvals') }}
                @if($pendingApprovals > 0)<span class="min-w-[1.5rem] text-center px-1.5 py-0.5 rounded-full bg-[#ff595e] text-white text-xs font-bold">{{ $pendingApprovals }}</span>@endif
            </a>
            <button onclick="document.getElementById('addUserModal').classList.remove('hidden')" class="bg-[#ff8555] hover:bg-[#f47548] text-white px-6 py-2.5 rounded-lg transition font-medium">
                {{ __('admin_ui.create_account') }}
            </button>
        </div>
    </div>
    <form id="accountFilterForm" method="GET" action="{{ route('admin.users.index') }}" class="mt-4 flex flex-col md:flex-row md:items-center gap-3">
        <input type="hidden" name="view" value="{{ $accountView }}">
        <div class="relative flex-1 md:max-w-xs">
            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-[#6b7280]">⌕</span>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="{{ __('admin_ui.search_by_name_or_email') }}" autocomplete="off"
                class="w-full pl-9 pr-4 py-2.5 border border-[#f1e7cc] rounded-lg focus:ring-2 focus:ring-[#ff8555] outline-none">
        </div>
        <select name="role" onchange="this.form.submit()" class="px-4 py-2.5 border border-[#f1e7cc] rounded-lg focus:ring-2 focus:ring-[#ff8555] outline-none">
            <option value="">{{ __('admin_ui.all_roles') }}</option>
            <option value="teacher" {{ request('role') == 'teacher' ? 'selected' : '' }}>{{ __('admin_ui.teacher') }}</option>
            <option value="parent" {{ request('role') == 'parent' ? 'selected' : '' }}>{{ __('admin_ui.parent') }}</option>
            <option value="student" {{ request('role') == 'student' ? 'selected' : '' }}>{{ __('admin_ui.student') }}</option>
            <option value="super_admin" {{ request('role') == 'super_admin' ? 'selected' : '' }}>{{ __('admin_ui.super_admin') }}</option>
        </select>
        <button type="submit" class="bg-[#ff8555] hover:bg-[#f47548] text-white px-5 py-2.5 rounded-lg transition font-medium">{{ __('admin_ui.filter') }}</button>
    </form>
</div>

<div class="grid grid-cols-2 md:grid-cols-4 gap-6 mb-6">
    <div class="bg-white rounded-xl shadow-sm p-4 text-center border-l-4 border-[#1982c4]">
        <p class="text-2xl font-bold text-[#182438]">{{ $stats['teachers'] }}</p>
        <p class="text-sm text-[#5f6873]">{{ __('admin_ui.teachers') }}</p>
    </div>
    <div class="bg-white rounded-xl shadow-sm p-4 text-center border-l-4 border-[#8ac926]">
        <p class="text-2xl font-bold text-[#8ac926]">{{ $stats['parents'] }}</p>
        <p class="text-sm text-[#5f6873]">{{ __('admin_ui.parents') }}</p>
    </div>
    <div class="bg-white rounded-xl shadow-sm p-4 text-center border-l-4 border-[#ff595e]">
        <p class="text-2xl font-bold text-[#ff595e]">{{ $stats['students'] }}</p>
        <p class="text-sm text-[#5f6873]">{{ __('admin_ui.students') }}</p>
    </div>
    <div class="bg-white rounded-xl shadow-sm p-4 text-center border-l-4 border-[#ffca3a]">
        <p class="text-2xl font-bold text-[#ffca3a]">{{ $stats['admins'] }}</p>
        <p class="text-sm text-[#5f6873]">{{ __('admin_ui.super_admins') }}</p>
    </div>
</div>

<div id="activeView" class="{{ $accountView === 'active' ? '' : 'hidden' }} bg-white rounded-xl shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-[#fffbf0]">
                <tr>
                    <th class="px-6 py-4 text-left text-sm font-semibold text-[#182438]">{{ __('admin_ui.name') }}</th>
                    <th class="px-6 py-4 text-left text-sm font-semibold text-[#182438]">{{ __('admin_ui.email') }}</th>
                    <th class="px-6 py-4 text-left text-sm font-semibold text-[#182438]">{{ __('admin_ui.role') }}</th>
                    <th class="px-6 py-4 text-left text-sm font-semibold text-[#182438]">{{ __('admin_ui.contact') }}</th>
                    <th class="px-6 py-4 text-center text-sm font-semibold text-[#182438]">{{ __('admin_ui.status') }}</th>
                    <th class="px-6 py-4 text-center text-sm font-semibold text-[#182438]">{{ __('admin_ui.actions') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#f1e7cc]">
                @forelse($users as $user)
                <tr class="hover:bg-[#fffbf0] transition">
                    <td class="px-6 py-4">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 bg-[#ff8555] rounded-full flex items-center justify-center text-white font-bold text-sm">
                                {{ strtoupper(substr($user->first_name, 0, 1)) }}{{ strtoupper(substr($user->last_name, 0, 1)) }}
                            </div>
                            <span class="font-medium text-[#182438]">{{ $user->full_name }}</span>
                        </div>
                    </td>
                    <td class="px-6 py-4 text-[#5f6873]">{{ $user->email }}</td>
                    <td class="px-6 py-4">
                        <span class="px-3 py-1 rounded-full text-xs font-semibold capitalize
                            {{ $user->role === 'teacher' ? 'bg-[#d3e8f6] text-[#0f5483]' : ($user->role === 'parent' ? 'bg-[#e6f4c8] text-[#4f7a0f]' : ($user->role === 'super_admin' ? 'bg-[#e8e0f0] text-[#473163]' : 'bg-[#fff0bf] text-[#8a6500]')) }}">
                            {{ __($user->role === 'admin' ? 'admin_ui.super_admin' : 'admin_ui.'.$user->role) }}
                        </span>
                    </td>
                    <td class="px-6 py-4 text-[#5f6873]">{{ $user->contact ?? __('design.not_available') }}</td>
                    <td class="px-6 py-4 text-center">
                        <span class="px-3 py-1 rounded-full text-xs font-semibold {{ $user->is_active ? 'bg-[#e6f4c8] text-[#4f7a0f]' : 'bg-[#f1e7cc] text-[#5f6873]' }}">
                            {{ $user->is_active ? __('admin_ui.active') : __('admin_ui.inactive') }}
                        </span>
                    </td>
                    <td class="px-6 py-4">
                        <div class="flex items-center justify-center gap-2">
                            @if($user->id !== auth()->id() && $user->role !== 'super_admin')
                            @php($editData = $user->only(['first_name', 'last_name', 'email', 'contact', 'role', 'is_active']) + [
                                'update_url' => route('admin.users.update', $user), 'selections_url' => route('admin.users.selections', $user),
                            ])
                            <button type="button" title="{{ __('admin_ui.edit') }}"
                                data-edit='@json($editData)'
                                class="edit-user-btn w-9 h-9 rounded-lg border border-[#f1e7cc] hover:bg-[#fffbf0] transition text-[#1982c4]">
                                <svg class="w-4 h-4 mx-auto" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"></path><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L8 18l-4 1 1-4Z"></path></svg>
                            </button>
                            <form method="POST" action="{{ route('admin.users.archive', $user) }}" class="archive-form" data-name="{{ $user->full_name }}" data-archived="0">
                                @csrf @method('PUT')
                                <button type="submit" title="{{ __('admin_ui.archive') }}"
                                    class="w-9 h-9 rounded-lg border border-[#f1e7cc] hover:bg-[#fffbf0] transition text-[#1982c4]">
                                    <img src="{{ asset('assets/icons/file-tray-stacked.svg') }}" alt="Paused" class="inline-block h-5 w-5">
                                </button>
                            </form>
                            @else
                            <span class="text-xs text-[#6b7280]">{{ __('design.not_available') }}</span>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" class="px-6 py-12 text-center text-[#6b7280]">{{ __('admin_ui.no_accounts_found') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $users->links() }}</div>
</div>

<div id="archivedView" class="{{ $accountView === 'archived' ? '' : 'hidden' }}">
    <div class="bg-white rounded-xl shadow-sm overflow-hidden">
        <div class="px-6 py-4 bg-[#fffbf0] border-b border-[#f1e7cc]">
            <h3 class="text-sm font-bold text-[#182438]">{{ __('admin_ui.archived_accounts') }}</h3>
            <p class="text-xs text-[#5f6873] mt-0.5">{{ __('admin_ui.archived_accounts_description') }}</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-[#fffbf0]">
                    <tr>
                        <th class="px-6 py-4 text-left text-sm font-semibold text-[#182438]">{{ __('admin_ui.name') }}</th>
                        <th class="px-6 py-4 text-left text-sm font-semibold text-[#182438]">{{ __('admin_ui.email') }}</th>
                        <th class="px-6 py-4 text-left text-sm font-semibold text-[#182438]">{{ __('admin_ui.role') }}</th>
                        <th class="px-6 py-4 text-left text-sm font-semibold text-[#182438]">{{ __('admin_ui.contact') }}</th>
                        <th class="px-6 py-4 text-center text-sm font-semibold text-[#182438]">{{ __('admin_ui.status') }}</th>
                        <th class="px-6 py-4 text-center text-sm font-semibold text-[#182438]">{{ __('admin_ui.actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#f1e7cc]">
                    @forelse($archivedUsers as $user)
                    <tr class="hover:bg-[#fffbf0] transition">
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 bg-[#c9ced6] rounded-full flex items-center justify-center text-white font-bold text-sm">
                                    {{ strtoupper(substr($user->first_name, 0, 1)) }}{{ strtoupper(substr($user->last_name, 0, 1)) }}
                                </div>
                                <span class="font-medium text-[#5f6873]">{{ $user->full_name }}</span>
                            </div>
                        </td>
                        <td class="px-6 py-4 text-[#5f6873]">{{ $user->email }}</td>
                        <td class="px-6 py-4">
                            <span class="px-3 py-1 rounded-full text-xs font-semibold capitalize
                                {{ $user->role === 'teacher' ? 'bg-[#d3e8f6] text-[#0f5483]' : ($user->role === 'parent' ? 'bg-[#e6f4c8] text-[#4f7a0f]' : ($user->role === 'super_admin' ? 'bg-[#e8e0f0] text-[#473163]' : 'bg-[#fff0bf] text-[#8a6500]')) }}">
                                {{ __($user->role === 'admin' ? 'admin_ui.super_admin' : 'admin_ui.'.$user->role) }}
                            </span>
                        </td>
                        <td class="px-6 py-4 text-[#5f6873]">{{ $user->contact ?? __('design.not_available') }}</td>
                        <td class="px-6 py-4 text-center">
                            <span class="px-3 py-1 rounded-full text-xs font-semibold bg-[#f1e7cc] text-[#5f6873]">{{ __('admin_ui.archived') }}</span>
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex items-center justify-center">
                                <form method="POST" action="{{ route('admin.users.archive', $user) }}" class="archive-form" data-name="{{ $user->full_name }}" data-archived="1">
                                    @csrf @method('PUT')
                                    <button type="submit" title="{{ __('admin_ui.restore') }}"
                                        class="w-9 h-9 rounded-lg border border-[#f1e7cc] hover:bg-[#fffbf0] transition text-[#6fa51c]">
                                        ▶
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="6" class="px-6 py-12 text-center text-[#6b7280]">{{ __('admin_ui.no_archived_accounts') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-3">{{ $archivedUsers->links() }}</div>
</div>

<div id="addUserModal" class="fixed inset-0 bg-black/50 flex items-start sm:items-center justify-center z-50 p-4 overflow-y-auto {{ $errors->any() && old('role') ? '' : 'hidden' }}">
    <div class="bg-white rounded-2xl p-5 sm:p-8 w-full max-w-md max-h-[90vh] flex flex-col">
        <div class="flex justify-between items-center mb-6 shrink-0">
            <h3 class="text-xl font-bold text-[#182438]">{{ __('admin_ui.create_account_title') }}</h3>
            <button onclick="this.closest('#addUserModal').classList.add('hidden')" class="text-[#6b7280] hover:text-[#5f6873] text-2xl">&times;</button>
        </div>
        <form method="POST" action="{{ route('admin.users.store') }}" class="space-y-4 overflow-y-auto pr-1 -mr-2">
            @csrf
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-[#182438] mb-2">{{ __('admin_ui.first_name') }}</label>
                    <input type="text" name="first_name" value="{{ $accountFields['first_name'] ?? '' }}" required class="kl-control">
                </div>
                <div>
                    <label class="block text-sm font-medium text-[#182438] mb-2">{{ __('admin_ui.last_name') }}</label>
                    <input type="text" name="last_name" value="{{ $accountFields['last_name'] ?? '' }}" required class="kl-control">
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium text-[#182438] mb-2">{{ __('admin_ui.email') }}</label>
                <input type="email" name="email" value="{{ $accountFields['email'] ?? '' }}" required class="kl-control">
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div id="addPasswordField">
                    <label class="block text-sm font-medium text-[#182438] mb-2">{{ __('admin_ui.password') }}</label>
                    <x-ui.password-input name="password" id="addPassword" required :minlength="config('kidlink.ui.password_min_length')" autocomplete="new-password" />
                </div>
                <div>
                    <label for="addRole" class="block text-sm font-medium text-kl-ink mb-2">{{ __('admin_ui.role') }}</label>
                    <select id="addRole" name="role" required class="kl-control">
                        @foreach(config('kidlink.ui.creatable_account_roles') as $role)
                            <option value="{{ $role }}" @selected(old('role') === $role)>{{ __('admin_ui.'.$role) }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <p id="addPasswordHelp" class="hidden text-sm text-kl-ink-muted">{{ __('hardening.parent_password_generated') }}</p>
            <x-ui.field id="addContact" name="contact" type="tel" :label="__('admin_ui.contact_number')"
                :value="old('contact')" :maxlength="config('kidlink.ui.contact_limit')" autocomplete="tel" required />
            <fieldset id="addStudentProfile" class="hidden space-y-4" disabled>
                <div class="grid gap-3 sm:grid-cols-2">
                    <x-ui.field as="select" name="sex" :label="__('school_year.child_form.sex')" required>
                        <option value="">{{ __('school_year.child_form.sex_placeholder') }}</option>
                        @foreach(\App\Modules\Profiling\Enums\StudentSex::cases() as $sex)
                            <option value="{{ $sex->value }}" @selected(old('sex') === $sex->value)>{{ $sex->label() }}</option>
                        @endforeach
                    </x-ui.field>
                    <x-ui.field name="date_of_birth" type="date" :label="__('teacher.date_of_birth')" :value="old('date_of_birth')"
                        :max="today()->toDateString()" required />
                </div>
                <div id="addStudentClassSection" class="space-y-3">
                    @if($year)
                        <x-school-year.year-select :year="$year" />
                        <x-profiling.age-group-select :value="old('age_group')" />
                        <x-ui.field as="select" name="section_id" id="addStudentClassName" :label="__('admin_ui.section_class')">
                            <option value="">{{ __('school_year.child_form.automatic_section') }}</option>
                            @foreach($sections as $section)
                                <option value="{{ $section->id }}" @selected((string) old('section_id') === (string) $section->id)>{{ $section->display_name }}</option>
                            @endforeach
                        </x-ui.field>
                        <x-ui.field name="enrolled_on" type="date" :label="__('enrollment.fields.enrolled_on')" required
                            :value="old('enrolled_on', $year->containsDate(today()->toDateString()) ? today()->toDateString() : $year->starts_on)"
                            :min="$year->starts_on" :max="$year->ends_on" />
                        <x-ui.field name="eligibility_reason" as="textarea" :label="__('enrollment.fields.eligibility_reason')"
                            :help="__('enrollment.eligibility_help')">{{ old('eligibility_reason') }}</x-ui.field>
                    @else
                        <x-ui.alert variant="warning">{{ __('school_year.gate_notice') }}</x-ui.alert>
                    @endif
                </div>
                <x-ui.field as="select" name="dominant_hand" id="addDominantHand" :label="__('student.hand_label')">
                    @foreach(\App\Modules\Profiling\Enums\Handedness::cases() as $hand)
                        <option value="{{ $hand->value }}" @selected(old('dominant_hand', \App\Modules\Profiling\Enums\Handedness::NotEstablished->value) === $hand->value)>{{ $hand->label() }}</option>
                    @endforeach
                </x-ui.field>
                <x-profiling.account-picker id="addCdwPicker" name="teacher_id" kind="cdws" :selected="$addSelections['cdws']"
                    :label="__('admin_ui.assign_teacher')" :search-label="__('school_year.cdw_search')" />
                <x-profiling.account-picker id="addParentPicker" name="parent_ids" kind="parents" :selected="$addSelections['parents']" :multiple="true"
                    :label="__('admin_ui.connect_parent_account_s')" :search-label="__('admin_ui.search_parents_by_name_or_email')" />
                <details class="space-y-3" @if(old('guardians') || $errors->has('guardians')) open @endif>
                    <summary class="kl-focus cursor-pointer font-semibold">{{ __('profiling.guardians') }}</summary>
                    <p>{{ __('records.guardian_required') }}</p>
                    @include('profiling.guardians.request-rows', ['draftGuardians' => [], 'allowEmpty' => true])
                </details>
            </fieldset>
            <div class="flex justify-end gap-3 pt-4">
                <button type="button" onclick="this.closest('#addUserModal').classList.add('hidden')" class="px-6 py-2.5 border border-[#f1e7cc] rounded-lg text-[#5f6873] hover:bg-[#fffbf0] transition">{{ __('admin_ui.cancel') }}</button>
                <button type="submit" class="px-6 py-2.5 bg-[#ff8555] text-white rounded-lg hover:bg-[#f47548] transition font-medium">{{ __('admin_ui.create_account_title') }}</button>
            </div>
        </form>
    </div>
</div>

<div id="editUserModal" class="fixed inset-0 bg-black/50 flex items-start sm:items-center justify-center z-50 hidden p-4 overflow-y-auto">
    <div class="bg-white rounded-2xl p-5 sm:p-8 w-full max-w-lg max-h-[90vh] overflow-y-auto">
        <div class="flex justify-between items-center mb-6">
            <h3 class="text-xl font-bold text-[#182438]">{{ __('admin_ui.edit_account') }}</h3>
            <button onclick="this.closest('#editUserModal').classList.add('hidden')" class="text-[#6b7280] hover:text-[#5f6873] text-2xl">&times;</button>
        </div>
        <form method="POST" id="editUserForm" class="space-y-4">
            @csrf @method('PUT')
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-[#182438] mb-2">{{ __('admin_ui.first_name') }}</label>
                    <input type="text" name="first_name" id="editFirstName" required class="w-full px-4 py-3 border border-[#f1e7cc] rounded-lg focus:ring-2 focus:ring-[#ff8555] outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-[#182438] mb-2">{{ __('admin_ui.last_name') }}</label>
                    <input type="text" name="last_name" id="editLastName" required class="w-full px-4 py-3 border border-[#f1e7cc] rounded-lg focus:ring-2 focus:ring-[#ff8555] outline-none">
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium text-[#182438] mb-2">{{ __('admin_ui.email') }}</label>
                <input type="email" name="email" id="editEmail" required class="w-full px-4 py-3 border border-[#f1e7cc] rounded-lg focus:ring-2 focus:ring-[#ff8555] outline-none">
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                <label class="block text-sm font-medium text-[#182438] mb-2">{{ __('admin_ui.contact_optional') }}</label>
                    <input type="text" name="contact" id="editContact" class="w-full px-4 py-3 border border-[#f1e7cc] rounded-lg focus:ring-2 focus:ring-[#ff8555] outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-[#182438] mb-2">{{ __('admin_ui.new_password_optional') }}</label>
                    <input type="password" name="password" id="editPassword" autocomplete="off" class="password-entry w-full px-4 py-3 border-2 border-[#e7dcc5] rounded-xl focus:border-[#ff8555] focus:ring-2 focus:ring-[#ff8555] outline-none" placeholder="{{ __('admin_ui.leave_blank_to_keep') }}">
                </div>
            </div>
            <label class="flex items-center gap-3 cursor-pointer">
                <input type="checkbox" name="is_active" id="editIsActive" value="1" class="w-5 h-5 text-[#ff8555] rounded focus:ring-[#ff8555]">
                <span class="text-sm font-medium text-[#182438]">{{ __('admin_ui.account_is_active') }}</span>
            </label>

            <div id="editHandField" class="hidden">
                <x-ui.field as="select" name="dominant_hand" id="editDominantHand" :label="__('student.hand_label')">
                    @foreach(\App\Modules\Profiling\Enums\Handedness::cases() as $hand)
                        <option value="{{ $hand->value }}">{{ $hand->label() }}</option>
                    @endforeach
                </x-ui.field>
            </div>
            <a id="editEnrollments" class="hidden text-sm font-semibold text-kl-primary underline">{{ __('enrollment.enrollments') }}</a>
            <div id="editConnections" class="hidden">
                <x-profiling.account-picker id="editChildPicker" name="student_ids" kind="children" :multiple="true" :disabled="true"
                    :label="__('admin_ui.connect_students')" :search-label="__('admin_ui.search_students')" />
            </div>
            <div id="editParentConnections" class="hidden">
                <x-profiling.account-picker id="editParentPicker" name="parent_ids" kind="parents" :multiple="true" :disabled="true"
                    :label="__('admin_ui.connect_parents')" :search-label="__('admin_ui.search_parents_by_name_or_email')" />
            </div>
            <p id="editChoicesFailed" role="alert" class="hidden text-sm font-semibold text-kl-danger">{{ __('hardening.account_search_failed') }}</p>

            <div class="flex justify-end gap-3 pt-4">
                <button type="button" onclick="this.closest('#editUserModal').classList.add('hidden')" class="px-6 py-2.5 border border-[#f1e7cc] rounded-lg text-[#5f6873] hover:bg-[#fffbf0] transition">{{ __('admin_ui.cancel') }}</button>
                <button type="submit" class="px-6 py-2.5 bg-[#ff8555] text-white rounded-lg hover:bg-[#f47548] transition font-medium">{{ __('admin_ui.save_changes') }}</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ \App\Support\Asset::v('js/account-picker.js') }}"></script>
<script>
const VIEWS = ['active', 'archived'];

function currentView() {
    return VIEWS.find(v => !document.getElementById(v + 'View').classList.contains('hidden')) || 'active';
}

function switchView(view) {
    const url = new URL(window.location.href);
    url.searchParams.set('view', view);
    url.searchParams.delete('active_page');
    url.searchParams.delete('archived_page');
    window.location.assign(url.toString());
}

// Search against the database, not just the ten rows currently on screen.
// Debouncing avoids a request for every keystroke.
const searchInput = document.querySelector('input[name="search"]');
const filterForm = document.getElementById('accountFilterForm');
let searchDebounce;
if (searchInput && filterForm) {
    searchInput.addEventListener('input', () => {
        window.clearTimeout(searchDebounce);
        searchDebounce = window.setTimeout(() => {
            filterForm.querySelector('input[name="view"]').value = currentView();
            filterForm.requestSubmit();
        }, 400);
    });
}

// Confirms an archive or restore using the selected account's name.
async function confirmArchiveChange(event) {
    event.preventDefault();
    const form = event.currentTarget;
    const name = form.dataset.name || @js(__('admin_ui.student'));
    const restoring = form.dataset.archived === '1';
    const result = await Swal.fire({
        title: restoring ? @js(__('admin_ui.restore_account_question')) : @js(__('admin_ui.archive_account_question')),
        text: restoring
            ? @js(__('admin_ui.account_will_be_able_to_login')).replace(':name', name)
            : @js(__('admin_ui.account_will_be_signed_out')).replace(':name', name),
        icon: restoring ? 'question' : 'warning',
        showCancelButton: true,
        confirmButtonColor: restoring ? 'rgb(var(--kl-success))' : 'rgb(var(--kl-danger))',
        cancelButtonColor: 'rgb(var(--kl-ink-muted))',
        confirmButtonText: restoring ? @js(__('admin_ui.yes_restore')) : @js(__('admin_ui.yes_archive')),
        cancelButtonText: @js(__('admin_ui.cancel')),
    });
    if (result.isConfirmed) {
        form.submit();
    }
}

for (const form of document.querySelectorAll('.archive-form')) {
    form.addEventListener('submit', confirmArchiveChange);
}

const editModal = document.getElementById('editUserModal');
const editForm = document.getElementById('editUserForm');
const editSubmit = editForm.querySelector('button[type="submit"]');
const editFailed = document.getElementById('editChoicesFailed');
let editRequest = 0;

// Enables only the connection picker for the current account role.
function setEditPicker(id, visible, options = []) {
    const picker = document.getElementById(id);
    picker.parentElement.classList.toggle('hidden', !visible);
    picker.disabled = !visible;
    window.dispatchEvent(new CustomEvent('account-picker-selection', { detail: { id, choices: options } }));
}

// Opens the account and fetches just the connections already selected.
async function editAccount(account) {
    const currentRequest = ++editRequest;
    document.getElementById('editFirstName').value = account.first_name;
    document.getElementById('editLastName').value = account.last_name;
    document.getElementById('editEmail').value = account.email;
    document.getElementById('editContact').value = account.contact || '';
    document.getElementById('editPassword').value = '';
    document.getElementById('editIsActive').checked = account.is_active;
    document.getElementById('editHandField').classList.add('hidden');
    const enrollments = document.getElementById('editEnrollments');
    enrollments.classList.add('hidden');
    editForm.action = account.update_url;
    editFailed.classList.add('hidden');
    setEditPicker('editChildPicker', false);
    setEditPicker('editParentPicker', false);
    editModal.classList.remove('hidden');

    const isChild = account.role === 'student';
    const isParent = account.role === 'parent';
    editSubmit.disabled = isChild || isParent;
    if (editSubmit.disabled) {
        try {
            const response = await fetch(account.selections_url, { headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error();
            const data = await response.json();
            if (currentRequest !== editRequest) return;

            document.getElementById('editDominantHand').value = data.hand || @js(\App\Modules\Profiling\Enums\Handedness::NotEstablished->value);
            document.getElementById('editHandField').classList.toggle('hidden', !isChild);
            if (data.enrollments_url) {
                enrollments.href = data.enrollments_url;
                enrollments.classList.remove('hidden');
            }
            setEditPicker('editChildPicker', isParent, isParent ? data.choices : []);
            setEditPicker('editParentPicker', isChild, isChild ? data.choices : []);
            editSubmit.disabled = false;
        } catch {
            if (currentRequest === editRequest) editFailed.classList.remove('hidden');
        }
    }
}

document.querySelectorAll('.edit-user-btn').forEach(button => {
    button.addEventListener('click', () => editAccount(JSON.parse(button.dataset.edit)));
});

const addUserRole = document.querySelector('#addUserModal select[name="role"]');
const addStudentProfile = document.getElementById('addStudentProfile');
const addPasswordField = document.getElementById('addPasswordField');
const addPasswordInput = document.getElementById('addPassword');
const addPasswordHelp = document.getElementById('addPasswordHelp');

// Shows the profile or password controls that apply to the selected account role.
function applyRoleFields() {
    const isStudent = addUserRole.value === 'student';
    const generated = isStudent || addUserRole.value === 'parent';
    addStudentProfile.classList.toggle('hidden', !isStudent);
    addStudentProfile.disabled = !isStudent;
    addPasswordField.classList.toggle('hidden', generated);
    addPasswordInput.disabled = generated;
    addPasswordInput.required = !generated;
    addPasswordHelp.classList.toggle('hidden', addUserRole.value !== 'parent');
}

addUserRole.addEventListener('change', applyRoleFields);
applyRoleFields();
</script>
@endpush
