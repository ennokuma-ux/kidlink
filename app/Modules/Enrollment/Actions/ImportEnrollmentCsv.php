<?php

namespace App\Modules\Enrollment\Actions;

use App\Models\Student;
use App\Models\User;
use App\Modules\Enrollment\Enums\ImportRowStatus;
use App\Modules\Enrollment\IntakeCsv;
use App\Modules\Enrollment\Models\EnrollmentImport;
use App\Modules\Enrollment\Models\EnrollmentImportRow;
use App\Modules\Profiling\Actions\ManageGuardians;
use App\Modules\Profiling\Actions\SaveChildProfile;
use App\Modules\SchoolYear\CenterSettings;
use App\Modules\SchoolYear\Models\SchoolYear;
use App\Support\AcademicYear;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class ImportEnrollmentCsv
{
    // Receives common intake services shared with the interactive workflow.
    public function __construct(
        private IntakeCsv $csv,
        private CenterSettings $settings,
        private EnrollChild $enroll,
        private SaveChildProfile $profiles,
        private ManageGuardians $guardians,
    ) {}

    // Stages validated preview rows without creating any intake records.
    public function preview(User $actor, UploadedFile $upload): EnrollmentImport
    {
        Gate::forUser($actor)->authorize('create', EnrollmentImport::class);
        $this->pruneExpired();
        $stream = fopen($upload->getPathname(), 'rb');
        if ($stream === false) {
            throw ValidationException::withMessages(['csv' => __('enrollment.csv.errors.unreadable')]);
        }

        try {
            $headers = $this->csv->headers(fgetcsv($stream, escape: '') ?: []);

            return DB::transaction(fn () => $this->stage($actor, $stream, $headers));
        } finally {
            fclose($stream);
        }
    }

    // Imports each ready row in its own transaction and retains a result for every row.
    public function confirm(User $actor, EnrollmentImport $batch): void
    {
        Gate::forUser($actor)->authorize('view', $batch);

        foreach ($batch->rows()->where('status', ImportRowStatus::Ready->value)->lazyById() as $row) {
            try {
                DB::transaction(fn () => $this->writeRow($actor, $batch, $row), config('kidlink.school_year.transaction_attempts'));
            } catch (ValidationException $exception) {
                $this->fail($batch, $row, $this->errors($exception));
            } catch (Throwable $exception) {
                Log::error('Enrollment CSV row failed.', ['row_id' => $row->id, 'exception' => $exception::class]);
                $this->fail($batch, $row, [__('enrollment.csv.errors.row_failed')]);
            }
        }

        EnrollmentImport::query()->whereKey($batch->id)->whereNull('confirmed_at')->update(['confirmed_at' => now()]);
    }

    // Removes expired preview material before the next upload.
    private function pruneExpired(): void
    {
        DB::transaction(function (): void {
            $expired = EnrollmentImport::query()->where('expires_at', '<=', now());
            EnrollmentImportRow::query()->whereIn('enrollment_import_id', (clone $expired)->select('id'))->delete();
            $expired->delete();
        });
    }

    // Parses the bounded file and keeps valid and invalid rows in their original order.
    private function stage(User $actor, mixed $stream, array $headers): EnrollmentImport
    {
        $batch = EnrollmentImport::create([
            'user_id' => $actor->id,
            'expires_at' => now()->addHours(config('kidlink.enrollment.csv_preview_hours')),
        ]);
        $center = $this->settings->values();
        $limit = config('kidlink.enrollment.csv_max_rows');
        $seen = [];
        $number = 1;
        $processed = 0;

        while (($cells = fgetcsv($stream, escape: '')) !== false) {
            $number++;
            if ($cells === [null]) {
                continue;
            }
            if (++$processed > $limit) {
                throw ValidationException::withMessages(['csv' => __('enrollment.csv.errors.limit', ['limit' => $limit])]);
            }

            $batch->rows()->create($this->previewRow($headers, $cells, $number, $center, $seen));
        }

        if ($processed === 0) {
            throw ValidationException::withMessages(['csv' => __('enrollment.csv.errors.empty')]);
        }

        return $batch;
    }

    // Validates one intake and records feedback without altering the child or school year.
    private function previewRow(array $headers, array $cells, int $number, array $center, array &$seen): array
    {
        $label = null;
        try {
            if (count($headers) !== count($cells) || ! mb_check_encoding($cells, 'UTF-8')) {
                throw ValidationException::withMessages(['csv' => __('enrollment.csv.errors.row_format')]);
            }

            $row = array_combine($headers, array_map(fn ($cell) => trim((string) $cell) === '' ? null : trim($cell), $cells));
            $label = Str::limit(trim(($row['first_name'] ?? '').' '.($row['last_name'] ?? '')), config('kidlink.profiling.name_limit'));
            $payload = $this->csv->payload($row);
            $year = $this->year($payload['school_year']);
            $student = $this->findChild($payload);
            if ($student?->enrollments()->where('school_year_id', $year->id)->exists()) {
                throw ValidationException::withMessages(['school_year' => __('enrollment.errors.already_enrolled')]);
            }

            $identity = $year->id.':'.($student?->id ?? $this->identity($payload['child']));
            if (isset($seen[$identity])) {
                throw ValidationException::withMessages(['school_year' => __('enrollment.csv.errors.duplicate')]);
            }

            $this->validateGuardians($payload['guardians']);
            $this->enroll->prepare($year, $payload['child']['date_of_birth'], $payload['enrollment'], null, 'enrollment.', $center);
            $seen[$identity] = true;

            return ['number' => $number, 'label' => $label, 'payload' => $payload, 'status' => ImportRowStatus::Ready];
        } catch (ValidationException $exception) {
            return ['number' => $number, 'label' => $label, 'errors' => $this->errors($exception), 'status' => ImportRowStatus::Invalid];
        }
    }

    // Writes one row and its result together so retries cannot duplicate a confirmed intake.
    private function writeRow(User $actor, EnrollmentImport $batch, EnrollmentImportRow $row): void
    {
        $ready = $batch->rows()->where('status', ImportRowStatus::Ready->value)->lockForUpdate()->find($row->id);
        if ($ready === null) {
            return;
        }

        $payload = $ready->payload;
        $year = $this->year($payload['school_year'], lock: true);
        $center = $this->settings->values(lock: true);
        $student = $this->findChild($payload) ?? $this->profiles->create($payload['child']);

        $this->enroll->import($actor, $student, $year, $payload['enrollment'], $center);
        $this->guardians->addIntakeGuardians($actor, $student, $payload['guardians'], reuseLinks: true);

        $ready->update(['status' => ImportRowStatus::Imported, 'payload' => null]);
    }

    // Finds a matching year already available for historical or active enrollment.
    private function year(string $label, bool $lock = false): SchoolYear
    {
        $query = SchoolYear::query()->where('label', AcademicYear::normalize($label));
        $year = ($lock ? $query->lockForUpdate() : $query)->first();
        if ($year === null) {
            throw ValidationException::withMessages(['school_year' => __('enrollment.csv.errors.school_year')]);
        }
        $this->enroll->validateImportYear($year);

        return $year;
    }

    // Identifies the child by their legal name and birth date, or by a verified explicit ID.
    private function findChild(array $payload): ?Student
    {
        $child = $payload['child'];
        $date = $child['date_of_birth'];
        $query = Student::query()->where('date_of_birth', '>=', $date)
            ->where('date_of_birth', '<', CarbonImmutable::parse($date)->addDay()->toDateString())
            ->whereRaw('lower(first_name) = ?', [mb_strtolower($child['first_name'])])
            ->whereRaw('lower(last_name) = ?', [mb_strtolower($child['last_name'])]);

        if (isset($payload['student_id'])) {
            return $query->find($payload['student_id'])
                ?? throw ValidationException::withMessages(['student_id' => __('enrollment.csv.errors.student_id')]);
        }

        $matches = $query->limit(2)->get();
        if ($matches->count() > 1) {
            throw ValidationException::withMessages(['student_id' => __('enrollment.csv.errors.ambiguous')]);
        }

        $match = $matches->first();
        if ($match !== null) {
            $this->verifyImplicitMatch($match, $child, $payload['guardians'] !== []);
        }

        return $match;
    }

    // Requires an explicit child ID for identity conflicts and any new guardian links.
    private function verifyImplicitMatch(Student $student, array $intake, bool $hasGuardians): void
    {
        foreach (['sex', 'middle_name', 'name_extension'] as $field) {
            if (filled($intake[$field] ?? null) && filled($student->{$field})
                && mb_strtolower($intake[$field]) !== mb_strtolower($student->{$field})) {
                throw ValidationException::withMessages(['student_id' => __('hardening.csv_identity_conflict')]);
            }
        }

        if ($hasGuardians) {
            throw ValidationException::withMessages(['student_id' => __('hardening.csv_guardian_id_required')]);
        }
    }

    // Makes a stable key for detecting repeated new children within a file.
    private function identity(array $child): string
    {
        return hash('sha256', json_encode([
            mb_strtolower($child['first_name']), mb_strtolower($child['last_name']),
            mb_strtolower($child['middle_name'] ?? ''), mb_strtolower($child['name_extension'] ?? ''), $child['date_of_birth'],
        ], JSON_THROW_ON_ERROR));
    }

    // Checks the optional parent logins before the preview is offered for confirmation.
    private function validateGuardians(array $guardians): void
    {
        foreach ($guardians as $index => $guardian) {
            $this->guardians->validateLogin($guardian['login_email'] ?? null, "guardians.$index.");
        }
    }

    // Saves a failed result only if another confirmation has not processed the row.
    private function fail(EnrollmentImport $batch, EnrollmentImportRow $row, array $errors): void
    {
        $batch->rows()->whereKey($row->id)->where('status', ImportRowStatus::Ready->value)->update([
            'status' => ImportRowStatus::Failed->value,
            'payload' => null,
            'errors' => json_encode($errors, JSON_THROW_ON_ERROR),
        ]);
    }

    // Flattens localized validation messages for display in the CSV grid.
    private function errors(ValidationException $exception): array
    {
        return array_merge(...array_values($exception->errors()));
    }
}
