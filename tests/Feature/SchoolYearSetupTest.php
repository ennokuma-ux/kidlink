<?php

namespace Tests\Feature;

use App\Models\AccountRequest;
use App\Models\Student;
use App\Models\User;
use App\Modules\Audit\Enums\AuditAction;
use App\Modules\Audit\Models\AuditLog;
use App\Modules\SchoolYear\CenterSettings;
use App\Modules\SchoolYear\Enums\SchoolYearStatus;
use App\Modules\SchoolYear\Models\SchoolYear;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SchoolYearSetupTest extends TestCase
{
    use RefreshDatabase;

    // Creates an account of the requested role for an admin setup test.
    private function account(string $role = 'super_admin', bool $active = true): User
    {
        return User::create([
            'first_name' => 'Setup',
            'last_name' => ucfirst($role),
            'email' => uniqid($role).'@test.local',
            'password' => bcrypt('password123'),
            'role' => $role,
            'is_active' => $active,
        ]);
    }

    // Supplies a date range for the requested starting year.
    private function yearData(int $start = 2026): array
    {
        $end = $start + 1;

        return ['label' => "$start-$end", 'starts_on' => "$start-06-01", 'ends_on' => "$end-05-31"];
    }

    // Supplies a valid section within the default center enrollment range.
    private function sectionData(?User $cdw = null): array
    {
        return ['name' => 'Sunflowers', 'age_min_months' => 24, 'age_max_months' => 35, 'session' => 'morning', 'capacity' => 20, 'teacher_id' => $cdw?->id];
    }

    // Supplies a valid exception in the 2026-2027 school year.
    private function exceptionData(): array
    {
        return ['date' => '2026-06-12', 'type' => 'holiday', 'title' => 'School holiday'];
    }

    // Checks and returns an audit entry written by the setup administrator.
    private function audit(AuditAction $action, User $actor): AuditLog
    {
        $log = AuditLog::query()->where('action', $action->value)->sole();
        $this->assertSame($actor->id, $log->user_id);
        $this->assertNotNull($log->created_at);

        return $log;
    }

    // Verifies draft creation, explicit activation and explicit closure with snapshots.
    public function test_school_year_lifecycle_is_audited(): void
    {
        $admin = $this->account();
        $index = route('admin.school-years.index');
        $this->actingAs($admin)->withHeader('User-Agent', 'KidLink PHPUnit')
            ->get($index)->assertOk()->assertSee(__('school_year.confirm.create_consequence'))->assertSee('<dialog', false);

        $this->post(route('admin.school-years.store'), $this->yearData())->assertRedirect($index)->assertSessionHasNoErrors();
        $year = SchoolYear::query()->sole();
        $created = $this->audit(AuditAction::SchoolYearCreated, $admin);
        $this->assertSame(SchoolYearStatus::Draft, $year->status);
        $this->assertSame((string) $year->id, $created->subject_id);
        $this->assertSame(SchoolYear::class, $created->subject_type);
        $this->assertSame('127.0.0.1', $created->ip);
        $this->assertSame('KidLink PHPUnit', $created->user_agent);
        $this->assertNull($created->before);
        $this->assertSame('2026-2027', $created->after['label']);
        $this->assertSame('draft', $created->after['status']);

        $this->get($index)->assertOk()->assertSee(__('school_year.confirm.activate_title', ['label' => $year->label]));
        $this->post(route('admin.school-years.activate', $year))->assertRedirect($index)->assertSessionHasNoErrors();
        $this->assertSame(SchoolYearStatus::Active, $year->refresh()->status);
        $this->assertNotNull($year->activated_at);
        $activated = $this->audit(AuditAction::SchoolYearActivated, $admin);
        $this->assertSame('draft', $activated->before['status']);
        $this->assertSame('active', $activated->after['status']);
        $this->assertSame($admin->id, $activated->after['activated_by']);

        $this->get($index)->assertOk()->assertSee(route('admin.school-years.show', $year).'#unfinished-work');
        $this->get(route('admin.school-years.show', $year))->assertOk()
            ->assertSee(__('school_year.confirm.close_consequence', ['label' => $year->label]));
        $this->post(route('admin.school-years.close', $year))->assertRedirect($index)->assertSessionHasNoErrors();
        $this->assertSame(SchoolYearStatus::Closed, $year->refresh()->status);
        $this->assertNotNull($year->closed_at);
        $closed = $this->audit(AuditAction::SchoolYearClosed, $admin);
        $this->assertSame('active', $closed->before['status']);
        $this->assertSame('closed', $closed->after['status']);
        $this->assertSame($admin->id, $closed->after['closed_by']);
        $this->assertDatabaseCount('audit_logs', 3);
    }

    // Refuses malformed labels, reversed or invalid dates, duplicate labels and overlapping years.
    public function test_school_year_creation_refuses_invalid_or_overlapping_dates(): void
    {
        $this->actingAs($this->account());
        SchoolYear::create($this->yearData());
        $url = route('admin.school-years.store');

        $this->post($url, ['label' => '2028-2030'] + $this->yearData(2028))->assertSessionHasErrors('label');
        $this->post($url, ['ends_on' => '2028-06-01'] + $this->yearData(2028))->assertSessionHasErrors('ends_on');
        $this->post($url, ['starts_on' => '2028-02-30'] + $this->yearData(2028))->assertSessionHasErrors('starts_on');
        $this->post($url, $this->yearData())->assertSessionHasErrors('label');
        $this->post($url, ['starts_on' => '2027-05-31'] + $this->yearData(2027))
            ->assertSessionHasErrors(['starts_on' => __('school_year.errors.overlap')]);
        $this->from(route('admin.school-years.index'))->followingRedirects()
            ->post($url, ['starts_on' => ['2028-06-01']] + $this->yearData(2028))
            ->assertOk()->assertSee(__('school_year.validation.date_format', ['attribute' => __('school_year.fields.starts_on')]));
        $this->assertDatabaseCount('school_years', 1);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    // Requires an explicit closure and makes closed years terminal.
    public function test_lifecycle_refuses_a_second_active_year_activation_of_a_closed_year_and_closure_of_a_draft(): void
    {
        $this->actingAs($this->account());
        $active = $this->createActiveSchoolYear();
        $draft = SchoolYear::create($this->yearData(2027));
        $closed = SchoolYear::create(['status' => SchoolYearStatus::Closed] + $this->yearData(2025));

        $this->post(route('admin.school-years.activate', $draft))
            ->assertSessionHasErrors(['school_year' => __('school_year.errors.close_first')]);
        $this->post(route('admin.school-years.activate', $closed))
            ->assertSessionHasErrors(['school_year' => __('school_year.errors.activate_draft')]);
        $this->post(route('admin.school-years.close', $draft))
            ->assertSessionHasErrors(['school_year' => __('school_year.errors.close_active')]);
        $this->assertSame(SchoolYearStatus::Active, $active->refresh()->status);
        $this->assertSame(SchoolYearStatus::Draft, $draft->refresh()->status);
        $this->assertSame(SchoolYearStatus::Closed, $closed->refresh()->status);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    // Proves the partial index rejects a second active row at the database boundary.
    public function test_database_blocks_two_active_years(): void
    {
        $this->createActiveSchoolYear();

        $this->expectException(QueryException::class);
        DB::table('school_years')->insert(['status' => 'active'] + $this->yearData(2027));
    }

    // Exercises section creation, reassignment, deletion and their audit entries.
    public function test_section_crud_is_audited(): void
    {
        $admin = $this->account();
        $cdw = $this->account('teacher');
        $year = SchoolYear::create($this->yearData());
        $this->actingAs($admin)->get(route('admin.school-years.sections.create', $year))->assertOk()->assertSee('teacher_id');
        $this->post(route('admin.school-years.sections.store', $year), $this->sectionData($cdw))->assertSessionHasNoErrors();

        $section = $year->sections()->sole();
        $this->get(route('admin.school-years.show', $year))->assertOk()->assertSee($section->name)->assertSee($cdw->full_name);
        $this->get(route('admin.school-years.sections.edit', [$year, $section]))->assertOk()->assertSee($cdw->full_name);
        $created = $this->audit(AuditAction::SectionCreated, $admin);
        $this->assertNull($created->before);
        $this->assertSame($cdw->id, $created->after['teacher_id']);

        $this->post(route('admin.school-years.activate', $year))->assertSessionHasNoErrors();
        $this->put(route('admin.school-years.sections.update', [$year, $section]), [
            'name' => 'Orchids', 'teacher_id' => null,
        ] + $this->sectionData())->assertSessionHasNoErrors();
        $updated = $this->audit(AuditAction::SectionUpdated, $admin);
        $this->assertSame('Sunflowers', $updated->before['name']);
        $this->assertSame('Orchids', $updated->after['name']);
        $this->assertNull($updated->after['teacher_id']);

        $this->delete(route('admin.school-years.sections.destroy', [$year, $section]))->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('sections', ['id' => $section->id]);
        $deleted = $this->audit(AuditAction::SectionDeleted, $admin);
        $this->assertSame('Orchids', $deleted->before['name']);
        $this->assertNull($deleted->after);
    }

    // Rejects invalid ages and ineligible CDWs while returning only eligible search results.
    public function test_section_validation_and_the_cdw_picker(): void
    {
        config(['kidlink.school_year.cdw_page_size' => 1]);
        $year = SchoolYear::create($this->yearData());
        $eligible = $this->account('teacher');
        $this->account('teacher');
        $archived = $this->account('teacher', false);
        $parent = $this->account('parent');
        $this->actingAs($this->account());

        $url = route('admin.school-years.sections.store', $year);
        $this->post($url, ['age_min_months' => 23] + $this->sectionData())->assertSessionHasErrors('age_min_months');
        $this->post($url, $this->sectionData($parent))->assertSessionHasErrors('teacher_id');
        $this->post($url, $this->sectionData($archived))->assertSessionHasErrors('teacher_id');
        $this->assertDatabaseCount('sections', 0);
        $this->assertDatabaseCount('audit_logs', 0);

        $picker = route('admin.school-years.cdws.index', $year);
        $first = $this->getJson($picker)->assertOk()->assertJsonCount(1, 'data');
        $next = $this->getJson($first->json('next_page_url'))->assertOk()->assertJsonCount(1, 'data');
        $this->assertNotSame($first->json('data.0.id'), $next->json('data.0.id'));
        $this->getJson($picker.'?'.http_build_query(['search' => $eligible->email]))
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $eligible->id);
        $this->getJson($picker.'?'.http_build_query(['search' => $archived->email]))->assertOk()->assertJsonCount(0, 'data');
    }

    // Checks weekday exceptions, calendar CRUD and snapshots for each change.
    public function test_calendar_crud_and_school_days(): void
    {
        $admin = $this->account();
        $this->actingAs($admin);
        $year = $this->createActiveSchoolYear();
        $weekday = Carbon::parse('2026-06-12');
        $this->assertTrue($year->isSchoolDay($weekday));
        $this->assertFalse($year->isSchoolDay(Carbon::parse('2026-06-13')));
        $this->assertFalse($year->isSchoolDay(Carbon::parse('2026-05-29')));

        $url = route('admin.school-years.calendar.store', $year);
        $this->get(route('admin.school-years.calendar.create', $year))->assertOk();
        $this->post($url, ['date' => '2026-05-29'] + $this->exceptionData())->assertSessionHasErrors('date');
        $this->post($url, $this->exceptionData())->assertSessionHasNoErrors();
        $day = $year->calendarDays()->sole();
        $this->get(route('admin.school-years.calendar.edit', [$year, $day]))->assertOk();
        $this->assertFalse($year->isSchoolDay($weekday));
        $created = $this->audit(AuditAction::CalendarDayCreated, $admin);
        $this->assertNull($created->before);
        $this->assertSame('holiday', $created->after['type']);
        $this->assertSame($admin->id, $created->after['created_by']);

        $this->put(route('admin.school-years.calendar.update', [$year, $day]), ['type' => 'event'] + $this->exceptionData())
            ->assertSessionHasNoErrors();
        $updated = $this->audit(AuditAction::CalendarDayUpdated, $admin);
        $this->assertSame('holiday', $updated->before['type']);
        $this->assertSame('event', $updated->after['type']);
        $this->assertTrue($year->isSchoolDay($weekday));

        $this->delete(route('admin.school-years.calendar.destroy', [$year, $day]))->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('school_calendar_days', ['id' => $day->id]);
        $deleted = $this->audit(AuditAction::CalendarDayDeleted, $admin);
        $this->assertSame('event', $deleted->before['type']);
        $this->assertNull($deleted->after);
    }

    // Protects closed years and prevents changing a record through another year.
    public function test_closed_years_and_nested_ownership_are_enforced(): void
    {
        $year = SchoolYear::create(['status' => SchoolYearStatus::Closed] + $this->yearData());
        $other = SchoolYear::create($this->yearData(2027));
        $section = $year->sections()->create($this->sectionData());
        $day = $year->calendarDays()->create($this->exceptionData());
        $this->actingAs($this->account())->get(route('admin.school-years.show', $year))->assertOk()
            ->assertSee($section->name)->assertSee($day->title)->assertSee(__('school_year.errors.closed_read_only'))
            ->assertDontSee(route('admin.school-years.sections.create', $year), false);

        $this->get(route('admin.school-years.sections.edit', [$year, $section]))->assertForbidden();
        $this->get(route('admin.school-years.calendar.edit', [$year, $day]))->assertForbidden();
        $this->post(route('admin.school-years.sections.store', $year), $this->sectionData())->assertSessionHasErrors('school_year');
        $this->put(route('admin.school-years.sections.update', [$year, $section]), $this->sectionData())->assertSessionHasErrors('school_year');
        $this->delete(route('admin.school-years.sections.destroy', [$year, $section]))->assertSessionHasErrors('school_year');
        $this->post(route('admin.school-years.calendar.store', $year), $this->exceptionData())->assertSessionHasErrors('school_year');
        $this->put(route('admin.school-years.calendar.update', [$year, $day]), $this->exceptionData())->assertSessionHasErrors('school_year');
        $this->delete(route('admin.school-years.calendar.destroy', [$year, $day]))->assertSessionHasErrors('school_year');
        $this->delete(route('admin.school-years.sections.destroy', [$other, $section]))->assertNotFound();
        $this->delete(route('admin.school-years.calendar.destroy', [$other, $day]))->assertNotFound();
        $this->assertDatabaseCount('audit_logs', 0);
    }

    // Verifies defaults, validation and the before and after values for settings.
    public function test_center_settings_can_be_reviewed_and_updated(): void
    {
        $admin = $this->account();
        $settings = app(CenterSettings::class);
        $defaults = config('kidlink.center.defaults');
        $this->assertSame($defaults, $settings->values());
        $this->assertFalse($settings->hasBeenReviewed());
        $this->actingAs($admin)->get(route('admin.center-settings.edit'))->assertOk()->assertSee($defaults['center_name']);

        $url = route('admin.center-settings.update');
        $this->put($url, ['enrollment_age_max_months' => 12, 'attendance_late_cutoff' => '28:30'] + $defaults)
            ->assertSessionHasErrors(['enrollment_age_max_months', 'attendance_late_cutoff']);
        $this->assertDatabaseCount('audit_logs', 0);

        $new = array_replace($defaults, ['center_name' => 'Sunshine Center', 'enrollment_age_min_months' => 30, 'attendance_grace_days' => 2]);
        $this->put($url, $new)->assertRedirect(route('admin.center-settings.edit'))->assertSessionHasNoErrors();
        $this->assertSame($new, $settings->values());
        $this->assertTrue($settings->hasBeenReviewed());
        $log = $this->audit(AuditAction::CenterSettingsUpdated, $admin);
        $this->assertEquals($defaults, $log->before);
        $this->assertEquals($new, $log->after);
        $this->assertDatabaseHas('center_settings', ['key' => 'center_name', 'updated_by' => $admin->id]);

        $year = SchoolYear::create($this->yearData());
        $this->post(route('admin.school-years.sections.store', $year), $this->sectionData())->assertSessionHasErrors('age_min_months');
    }

    // Checks the setup progress against saved configuration and the active year's records.
    public function test_dashboard_checklist_and_counts_follow_the_data(): void
    {
        $admin = $this->account();
        $this->post('/login', ['email' => $admin->email, 'password' => 'password123'])->assertRedirect('/admin');
        $this->get('/dashboard')->assertRedirect('/admin');
        $this->get('/login')->assertRedirect('/admin');
        $this->get('/admin')->assertOk()->assertViewIs('admin.dashboard')->assertSee(__('school_year.no_active'))
            ->assertViewHas('checklist', array_fill_keys(['school_year', 'sections', 'calendar', 'settings', 'cdws'], false));

        $cdw = $this->account('teacher');
        $year = $this->createActiveSchoolYear();
        $section = $year->sections()->create($this->sectionData($cdw));
        $year->sections()->create(['name' => 'Daisies'] + $this->sectionData($cdw));
        $year->calendarDays()->create($this->exceptionData());
        $this->put(route('admin.center-settings.update'), config('kidlink.center.defaults'))->assertSessionHasNoErrors();

        foreach (['2026-2027', '2025-2026'] as $label) {
            $child = Student::create([
                'first_name' => 'Test', 'last_name' => 'Child', 'sex' => 'Female',
                'date_of_birth' => '2022-09-01', 'academic_year' => $label,
            ]);
            if ($label === $year->label) {
                $child->enrollments()->create([
                    'school_year_id' => $year->id, 'section_id' => $section->id,
                    'enrolled_on' => $year->starts_on, 'age_months_at_start' => 45, 'eligibility' => 'eligible',
                ]);
            }
        }
        AccountRequest::create([
            'requested_by' => $cdw->id, 'role' => 'parent', 'first_name' => 'Test', 'last_name' => 'Guardian',
            'email' => 'pending@test.local', 'status' => 'pending',
        ]);

        $this->get('/admin')->assertOk()->assertSee('SY 2026-2027')
            ->assertViewHas('checklist', array_fill_keys(['school_year', 'sections', 'calendar', 'settings', 'cdws'], true))
            ->assertViewHasAll(['sectionCount' => 2, 'assignedCdwCount' => 1, 'pendingAccountRequests' => 1]);

        $cdw->update(['is_active' => false]);
        $this->get('/admin')->assertViewHas('checklist', [
            'school_year' => true, 'sections' => false, 'calendar' => true, 'settings' => true, 'cdws' => false,
        ])->assertViewHas('assignedCdwCount', 0);
    }

    // Tests the audit log's action and user filters, pagination and read-only route.
    public function test_audit_history_filters_and_paginates(): void
    {
        config(['kidlink.audit.page_size' => 1]);
        $first = $this->account();
        $second = $this->account();
        $store = route('admin.school-years.store');
        $this->actingAs($first)->post($store, $this->yearData())->assertSessionHasNoErrors();
        $this->actingAs($second)->post($store, $this->yearData(2027))->assertSessionHasNoErrors();
        $this->post(route('admin.school-years.activate', SchoolYear::query()->firstOrFail()))->assertSessionHasNoErrors();

        $url = route('admin.audit-logs.index');
        $this->get($url)->assertOk()->assertSee(__('audit.actions.school_year.activated'))->assertSee('Page 1 of 3');
        $this->get($url.'?'.http_build_query(['action' => AuditAction::SchoolYearCreated->value, 'user_id' => $first->id]))
            ->assertOk()->assertSee('2026-2027')->assertDontSee('2027-2028');
        $this->get($url.'?action=unknown')->assertSessionHasErrors('action');
        $this->post($url)->assertMethodNotAllowed();
        $this->delete($url)->assertMethodNotAllowed();
    }

    // Lists the roles that may never access Super Admin setup.
    public static function otherRoles(): array
    {
        return [['teacher'], ['parent'], ['student']];
    }

    #[DataProvider('otherRoles')]
    // Blocks every new admin endpoint for CDWs, parents and students.
    public function test_other_roles_cannot_access_setup_or_audit_routes(string $role): void
    {
        $year = SchoolYear::create($this->yearData());
        $section = $year->sections()->create($this->sectionData());
        $day = $year->calendarDays()->create($this->exceptionData());
        $this->actingAs($this->account($role));
        $prefix = '/admin/school-years/'.$year->id;

        foreach ([
            ['GET', '/admin'],
            ['GET', '/admin/school-years'],
            ['POST', '/admin/school-years'],
            ['GET', $prefix],
            ['GET', '/admin/school-years/999999'],
            ['POST', "$prefix/activate"],
            ['POST', "$prefix/close"],
            ['GET', "$prefix/sections/create"],
            ['GET', "$prefix/sections/$section->id/edit"],
            ['GET', "$prefix/cdws"],
            ['POST', "$prefix/sections"],
            ['PUT', "$prefix/sections/$section->id"],
            ['DELETE', "$prefix/sections/$section->id"],
            ['GET', "$prefix/calendar/create"],
            ['GET', "$prefix/calendar/$day->id/edit"],
            ['POST', "$prefix/calendar"],
            ['PUT', "$prefix/calendar/$day->id"],
            ['DELETE', "$prefix/calendar/$day->id"],
            ['GET', '/admin/center-settings'],
            ['PUT', '/admin/center-settings'],
            ['GET', '/admin/audit-logs'],
        ] as [$method, $url]) {
            $this->call($method, $url)->assertForbidden();
        }
        $this->assertDatabaseCount('audit_logs', 0);
    }
}
