<x-ui.card id="unfinished-work" class="space-y-5">
    <x-ui.page-header :title="__('hardening.unfinished_work')" />
    @if($draftSheets->total())
        @php($sheetColumns = [__('school_year.fields.date'), __('enrollment.fields.section_id'), __('school_year.fields.teacher_id')])
        <div class="space-y-2">
            <h3 class="font-semibold">{{ trans_choice('hardening.close_attendance_drafts', $draftSheets->total()) }}</h3>
            <x-ui.table :columns="$sheetColumns" :caption="__('hardening.draft_attendance_sheets')">
                @foreach($draftSheets as $draftSheet)
                    <tr>
                        <x-ui.table-cell :label="$sheetColumns[0]">{{ $draftSheet->date->toDateString() }}</x-ui.table-cell>
                        <x-ui.table-cell :label="$sheetColumns[1]">{{ $draftSheet->section->display_name }}</x-ui.table-cell>
                        <x-ui.table-cell :label="$sheetColumns[2]">{{ $draftSheet->section->teacher?->full_name ?? __('school_year.unassigned') }}</x-ui.table-cell>
                    </tr>
                @endforeach
            </x-ui.table>
            <x-school-year.pagination :paginator="$draftSheets" />
        </div>
    @endif
    @if($draftEvaluations->total())
        @php($evaluationColumns = [__('school_year.fields.date'), __('attendance.child'), __('eccd_checklist.examiner')])
        <div class="space-y-2">
            <h3 class="font-semibold">{{ trans_choice('hardening.close_eccd_drafts', $draftEvaluations->total()) }}</h3>
            <x-ui.table :columns="$evaluationColumns" :caption="__('hardening.draft_eccd_evaluations')">
                @foreach($draftEvaluations as $draftEvaluation)
                    <tr>
                        <x-ui.table-cell :label="$evaluationColumns[0]">{{ $draftEvaluation->tested_on->toDateString() }}</x-ui.table-cell>
                        <x-ui.table-cell :label="$evaluationColumns[1]">{{ $draftEvaluation->student->name }}</x-ui.table-cell>
                        <x-ui.table-cell :label="$evaluationColumns[2]">{{ $draftEvaluation->examiner_name }}</x-ui.table-cell>
                    </tr>
                @endforeach
            </x-ui.table>
            <x-school-year.pagination :paginator="$draftEvaluations" />
        </div>
    @endif
    @if($missingTermEvaluations->total())
        <x-ui.alert variant="warning">{{ trans_choice('eccd_terms.missing_warning', $missingTermEvaluations->total()) }}</x-ui.alert>
        <x-ui.table :caption="__('eccd_terms.missing')" :columns="[__('attendance.child'), __('eccd_terms.assessment_term'), __('eccd_checklist.due_by')]">
            @foreach($missingTermEvaluations as $entry)
                <tr>
                    <x-ui.table-cell :label="__('attendance.child')">
                        <a class="kl-focus underline" href="{{ route('children.eccd', $entry->student) }}">{{ $entry->student->name }}</a>
                    </x-ui.table-cell>
                    <x-ui.table-cell :label="__('eccd_terms.assessment_term')">{{ __('eccd_terms.term', ['number' => $entry->term_number]) }}</x-ui.table-cell>
                    <x-ui.table-cell :label="__('eccd_checklist.due_by')">{{ $entry->term_due }}</x-ui.table-cell>
                </tr>
            @endforeach
        </x-ui.table>
        <x-school-year.pagination :paginator="$missingTermEvaluations" />
    @endif
    <x-ui.confirm :title="__('school_year.confirm.close_title', ['label' => $year->label])"
        :consequence="__('school_year.confirm.close_consequence', ['label' => $year->label])"
        :verb="__('school_year.close')" :action="route('admin.school-years.close', $year)" />
</x-ui.card>
