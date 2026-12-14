<x-ui.card :title="__('cdw.learner_accounts')">
    <x-ui.table :caption="__('cdw.learner_accounts')" :is-empty="$students->isEmpty()"
        :columns="[__('cdw.learner'), __('cdw.parent_guardian'), __('teacher.contact'), __('cdw.portal_access'), __('teacher.class'), __('teacher.actions')]">
        <x-slot:empty><x-ui.empty-state :message="__('teacher.no_students_found')" /></x-slot:empty>
        @foreach($students as $student)
            @php
                $guardians = $student->guardians;
                $legacyParents = $student->parents->merge(collect([$student->parent])->filter());
                $portalUsers = $guardians->pluck('user')->filter()->merge($legacyParents)->unique('id');
                $pendingPortal = $pendingChildren->has($student->id);
            @endphp
            <tr role="row">
                <x-ui.table-cell :label="__('cdw.learner')">
                    <div class="flex items-center gap-3">
                        <x-ui.avatar :student="$student" :mascot-only="! $student->teacher_id" />
                        @if($student->teacher_id)
                            <a class="kl-focus font-semibold text-kl-primary underline" href="{{ route('children.show', $student) }}">{{ $student->name }}</a>
                        @else
                            <span class="font-semibold">{{ $student->name }}</span>
                        @endif
                    </div>
                    <p class="mt-1 text-xs text-kl-ink-muted">
                        {{ \App\Models\Student::ageLabel($student->age) }} &middot; {{ __('student.hand_label') }}
                        <span>{{ $student->handLabel() }}</span>
                    </p>
                </x-ui.table-cell>
                <x-ui.table-cell :label="__('cdw.parent_guardian')">{{ $guardians->pluck('name')->merge($legacyParents->pluck('full_name'))->filter()->unique()->implode(', ') ?: __('profiling.unspecified') }}</x-ui.table-cell>
                <x-ui.table-cell :label="__('teacher.contact')" mono class="break-words">
                    {{ $guardians->pluck('contact')->merge($portalUsers->pluck('email'))->merge($portalUsers->pluck('contact'))->filter()->unique()->implode(', ') ?: __('profiling.unspecified') }}
                </x-ui.table-cell>
                <x-ui.table-cell :label="__('cdw.portal_access')">
                    @if($portalUsers->contains('is_active', true))
                        <x-ui.badge variant="success">{{ __('cdw.portal_active') }}</x-ui.badge>
                    @elseif($pendingPortal)
                        <x-ui.badge variant="warning">{{ __('cdw.pending_account') }}</x-ui.badge>
                    @else
                        <x-ui.badge>{{ $portalUsers->isNotEmpty() ? __('teacher.archived_badge') : __('cdw.no_portal') }}</x-ui.badge>
                    @endif
                </x-ui.table-cell>
                <x-ui.table-cell :label="__('teacher.class')">
                    <x-records.label :token="$student->section_token">{{ $student->section_display }}</x-records.label>
                    <p class="mt-1 text-xs text-kl-ink-muted">{{ $student->academic_year ?? __('profiling.unspecified') }}</p>
                    @if($student->enrolled_date)
                        <p class="text-xs text-kl-ink-muted">{{ __('cdw.enrolled_on', ['date' => $student->enrolled_date->toDateString()]) }}</p>
                    @endif
                </x-ui.table-cell>
                <x-ui.table-cell :label="__('teacher.actions')">
                    <form method="POST" action="{{ route('teacher.accounts.toggle', $student) }}"
                        data-confirm="{{ __('teacher.archive_student_confirm') }} {{ $student->full_name }}?" data-confirm-title="{{ __('teacher.archive_title') }}" data-confirm-yes="{{ __('teacher.archive') }}" data-confirm-no="{{ __('teacher.cancel') }}">
                        @csrf @method('PUT')
                        <x-ui.button type="submit" size="sm" variant="secondary">{{ __('teacher.archive') }}</x-ui.button>
                    </form>
                </x-ui.table-cell>
            </tr>
        @endforeach
    </x-ui.table>
    <x-school-year.pagination :paginator="$students" />
</x-ui.card>
