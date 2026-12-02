<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Modules\Enrollment\Enums\ImportRowStatus;
use App\Modules\Enrollment\IntakeCsv;
use App\Modules\Enrollment\Models\EnrollmentImport;
use App\Modules\SchoolYear\Enums\SchoolYearStatus;
use App\Modules\SchoolYear\Models\SchoolYear;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Concerns\CreatesPhaseThreeFixtures;
use Tests\TestCase;

class EnrollmentCsvTest extends TestCase
{
    use CreatesPhaseThreeFixtures;
    use RefreshDatabase;

    // Renders the template and imports a page-spanning historical file on confirmation.
    public function test_csv_template_and_historical_import_work_for_more_than_one_hundred_children(): void
    {
        config(['kidlink.enrollment.page_size' => 10]);
        $admin = $this->account('super_admin');
        $year = $this->pastYear();
        $section = $this->section($year, attributes: ['age_min_months' => 30, 'age_max_months' => 42]);
        $template = $this->actingAs($admin)->get(route('admin.enrollment-imports.template'))->assertOk()
            ->assertDownload('kidlink-enrollment-template.csv')->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBFfacility_region,", $template);
        $this->assertStringContainsString('nickname,sex,birth_order,siblings_count,date_of_birth,birth_registered,birthplace', $template);
        $this->assertStringContainsString('guardian_2_relationship', $template);
        $this->get(route('admin.enrollment-imports.create'))->assertOk()->assertSee('Download CSV template');

        $rows = [];
        for ($index = 1; $index <= 105; $index++) {
            $rows[] = $this->row('Child '.$index, ['section_name' => $section->name, 'birth_order' => '2', 'participation' => 'in_kind']);
        }
        $batch = $this->preview($rows);
        $this->assertDatabaseCount('students', 0);
        $this->get(route('admin.enrollment-imports.show', $batch))->assertOk()->assertSee('Ready (105)')->assertDontSee('Child 105');

        $this->post(route('admin.enrollment-imports.confirm', $batch))->assertRedirect(route('admin.enrollment-imports.show', $batch));
        $this->get(route('admin.enrollment-imports.show', [$batch, 'page' => 11]))->assertOk()
            ->assertSee('Import summary')->assertSee('Imported (105)')->assertSee('Child 105');
        $this->assertDatabaseCount('students', 105);
        $this->assertDatabaseCount('guardians', 105);
        $this->assertDatabaseCount('enrollments', 105);
        $this->assertDatabaseHas('enrollments', [
            'school_year_id' => $year->id, 'section_id' => $section->id, 'birth_order' => 2, 'participation' => 'in_kind',
        ]);
        $this->post(route('admin.enrollment-imports.confirm', $batch))->assertRedirect();
        $this->assertDatabaseCount('enrollments', 105);
        $this->assertSame(0, $batch->rows()->whereNotNull('payload')->count());
    }

    // Shows row-specific errors and validates the header without creating children during preview.
    public function test_preview_shows_row_errors_and_discards_invalid_rows(): void
    {
        $this->pastYear();
        $this->actingAs($this->account('super_admin'));
        $this->post(route('admin.enrollment-imports.store'), [
            'csv' => UploadedFile::fake()->createWithContent('broken.csv', "wrong,header\nsome,row"),
        ])->assertSessionHasErrors('csv');

        $batch = $this->preview([
            $this->row('Good'),
            $this->row('BadYear', ['school_year' => 'Summer 2024']),
            $this->row('BadGuardian', ['guardian_relationship' => 'neighbor']),
            $this->row('Good'),
        ]);
        $this->get(route('admin.enrollment-imports.show', $batch))->assertOk()
            ->assertSee('Ready (1)')->assertSee('Invalid (3)')->assertSee(__('enrollment.csv.errors.school_year'))
            ->assertSee(__('enrollment.csv.errors.duplicate'))->assertSee('BadGuardian');

        $this->assertDatabaseCount('students', 0);
        $this->assertDatabaseCount('guardians', 0);
        $this->assertDatabaseCount('enrollments', 0);
        $this->post(route('admin.enrollment-imports.confirm', $batch))->assertRedirect();
        $this->assertDatabaseCount('students', 1);
        $this->assertDatabaseMissing('students', ['first_name' => 'BadGuardian']);
    }

    // Rolls back a row that fails after preview while committing the other rows.
    public function test_one_failed_confirmation_does_not_undo_other_valid_rows(): void
    {
        $this->pastYear();
        $parent = $this->account('parent');
        $this->actingAs($this->account('super_admin'));
        $batch = $this->preview([
            $this->row('No Partial Data', [
                'guardian_2_first_name' => 'Bea', 'guardian_2_last_name' => 'Rivera', 'guardian_2_relationship' => 'mother',
                'guardian_2_login_email' => $parent->email,
            ]),
            $this->row('Imported Child'),
        ]);
        $this->assertDatabaseMissing('students', ['first_name' => 'Imported Child']);
        $encodedPayload = DB::table('enrollment_import_rows')->where('enrollment_import_id', $batch->id)->value('payload');
        $this->assertStringNotContainsString($parent->email, $encodedPayload);
        $parent->update(['is_active' => false]);

        $this->post(route('admin.enrollment-imports.confirm', $batch))->assertRedirect();
        $this->get(route('admin.enrollment-imports.show', $batch))->assertOk()->assertSee('Failed (1)')->assertSee('Imported (1)')
            ->assertSee(__('profiling.errors.parent_login'));

        $this->assertDatabaseMissing('students', ['first_name' => 'No Partial Data']);
        $this->assertDatabaseHas('students', ['first_name' => 'Imported Child']);
        $this->assertDatabaseCount('guardians', 1);
        $this->assertDatabaseCount('guardian_student', 1);
        $this->assertDatabaseCount('enrollments', 1);
        $this->assertSame(ImportRowStatus::Failed, $batch->rows()->where('number', 2)->firstOrFail()->status);
    }

    // Reuses the child's profile and guardian across imported years after verifying its ID.
    public function test_historical_intakes_for_the_same_child_reuse_the_profile(): void
    {
        $this->pastYear();
        SchoolYear::create([
            'label' => '2025-2026', 'starts_on' => '2025-06-01', 'ends_on' => '2026-05-31', 'status' => SchoolYearStatus::Closed,
        ]);
        $batch = $this->actingAs($this->account('super_admin'))->preview([$this->row('One Child')]);
        $this->post(route('admin.enrollment-imports.confirm', $batch))->assertRedirect();
        $child = Student::sole();
        $batch = $this->preview([$this->row('One Child', ['school_year' => '2025-2026', 'student_id' => $child->id])]);

        $this->post(route('admin.enrollment-imports.confirm', $batch))->assertRedirect();
        $this->assertSame($child->id, Student::sole()->id);
        $this->assertSame(2, $child->enrollments()->count());
        $this->assertSame(1, $child->guardians()->count());
        $this->assertNull($child->teacher_id);
    }

    // Requires a verified student ID for a conflicting identity or a guardian on an existing profile.
    public function test_csv_identity_conflicts_and_guardian_links_require_an_explicit_student_id(): void
    {
        $this->pastYear();
        $child = $this->child(attributes: ['first_name' => 'Found', 'date_of_birth' => '2021-08-02', 'sex' => 'Male']);
        $this->actingAs($this->account('super_admin'));
        $batch = $this->preview([
            $this->row('Found'),
            $this->row('Found', ['sex' => 'male']),
            $this->row('Found', ['student_id' => $child->id]),
        ]);

        $rows = $batch->rows()->orderBy('number')->get();
        $this->assertSame(ImportRowStatus::Invalid, $rows[0]->status);
        $this->assertContains(__('hardening.csv_identity_conflict'), $rows[0]->errors);
        $this->assertSame(ImportRowStatus::Invalid, $rows[1]->status);
        $this->assertContains(__('hardening.csv_guardian_id_required'), $rows[1]->errors);
        $this->assertSame(ImportRowStatus::Ready, $rows[2]->status);
        $this->assertDatabaseCount('guardians', 0);

        $this->post(route('admin.enrollment-imports.confirm', $batch))->assertRedirect();
        $this->assertSame('Male', $child->fresh()->sex);
        $this->assertSame(1, $child->enrollments()->count());
        $this->assertSame(1, $child->guardians()->count());
        $this->assertDatabaseCount('students', 1);
    }

    // Rejects rows whose enrollment dates lie outside the selected year.
    public function test_enrollment_csv_rejects_dates_outside_the_selected_year(): void
    {
        $year = $this->pastYear();
        $batch = $this->actingAs($this->account('super_admin'))->preview([
            $this->row('Before', ['enrolled_on' => '2024-05-31']),
            $this->row('After', ['enrolled_on' => '2025-06-01']),
            $this->row('Boundary', ['enrolled_on' => $year->ends_on]),
        ]);

        $rows = $batch->rows()->orderBy('number')->get();
        $error = __('hardening.enrollment_date', ['start' => $year->starts_on, 'end' => $year->ends_on]);
        $this->assertContains($error, $rows[0]->errors);
        $this->assertContains($error, $rows[1]->errors);
        $this->assertSame(ImportRowStatus::Ready, $rows[2]->status);
        $this->post(route('admin.enrollment-imports.confirm', $batch))->assertRedirect();
        $this->assertSame($year->ends_on, Student::sole()->enrollments()->sole()->enrolled_on->toDateString());
    }

    // Creates a historical draft equivalent to a year imported in Phase 2.
    private function pastYear(): SchoolYear
    {
        return SchoolYear::create(['label' => '2024-2025', 'starts_on' => '2024-06-01', 'ends_on' => '2025-05-31']);
    }

    // Builds one complete CSV row with optional overrides.
    private function row(string $first, array $fields = []): array
    {
        return $fields + [
            'school_year' => '2024/25', 'first_name' => $first, 'last_name' => 'Rivera', 'sex' => 'female',
            'date_of_birth' => '2021-08-02', 'birth_registered' => 'yes', 'guardian_first_name' => 'Ana',
            'guardian_last_name' => 'Rivera', 'guardian_relationship' => 'mother', 'guardian_is_primary' => 'yes',
        ];
    }

    // Uploads the official header and sample rows to the preview route.
    private function preview(array $rows): EnrollmentImport
    {
        $stream = fopen('php://temp', 'r+');
        $header = app(IntakeCsv::class)->headings();
        fputcsv($stream, $header, escape: '');
        foreach ($rows as $row) {
            fputcsv($stream, array_map(fn (string $key) => $row[$key] ?? '', $header), escape: '');
        }
        rewind($stream);
        $csv = stream_get_contents($stream);
        fclose($stream);

        $response = $this->post(route('admin.enrollment-imports.store'), [
            'csv' => UploadedFile::fake()->createWithContent('intake.csv', $csv),
        ])->assertSessionHasNoErrors();
        $batch = EnrollmentImport::query()->latest('created_at')->orderByDesc('id')->firstOrFail();
        $response->assertRedirect(route('admin.enrollment-imports.show', $batch));

        return $batch;
    }
}
