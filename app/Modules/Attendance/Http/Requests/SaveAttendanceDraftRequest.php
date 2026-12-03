<?php

namespace App\Modules\Attendance\Http\Requests;

use App\Modules\Attendance\Actions\AttendanceProof;
use App\Modules\Attendance\Enums\AttendanceStatus;
use App\Modules\Attendance\Models\AttendanceSheet;
use App\Modules\SchoolYear\Models\Section;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SaveAttendanceDraftRequest extends FormRequest
{
    // Refuses other roles and any explicitly selected section the worker does not own.
    public function authorize(): bool|Response
    {
        if (! $this->user()->can('browse', AttendanceSheet::class)) {
            return false;
        }

        $sectionId = filter_var($this->input('section_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $section = $sectionId === false ? null : Section::find($sectionId);

        return $section === null ? true : Gate::forUser($this->user())->inspect('record', [AttendanceSheet::class, $section]);
    }

    // Validates a bounded page of marks and the filters to restore after saving.
    public function rules(): array
    {
        return [
            'section_id' => ['required', 'integer', 'min:1', Rule::exists(Section::class, 'id')],
            'date' => ['required', 'date_format:Y-m-d'],
            'revision' => ['required', 'integer', 'min:0'],
            'marks' => ['present', 'array', 'max:'.config('kidlink.attendance.roster_page_size')],
            'marks.*' => ['array:status,arrival_time,reason,proof'],
            'marks.*.proof' => AttendanceProof::rules(),
            'marks.*.status' => ['nullable', Rule::enum(AttendanceStatus::class)],
            'marks.*.arrival_time' => ['nullable', 'date_format:H:i'],
            'marks.*.reason' => ['nullable', 'string', 'max:'.config('kidlink.attendance.reason_limit')],
            'search' => ['nullable', 'string', 'max:'.config('kidlink.attendance.search_limit')],
            'page' => ['nullable', 'integer', 'min:1'],
            'review' => ['sometimes', 'boolean'],
        ];
    }

    // Supplies localized feedback for invalid form values.
    public function messages(): array
    {
        return ['revision.required' => __('hardening.stale_attendance')] + __('attendance.validation');
    }

    // Returns the selected calendar date in the center's timezone.
    public function day(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->validated('date'));
    }

    // Requires canonical positive student IDs before they are sent to the roster query.
    public function marks(): array
    {
        $marks = $this->validated('marks');
        foreach (array_keys($marks) as $id) {
            if (! is_int($id) || $id < 1) {
                throw ValidationException::withMessages(['marks' => __('attendance.errors.roster')]);
            }
        }

        return $marks;
    }
}
