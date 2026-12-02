<?php

namespace Tests\Feature;

use App\Models\AccountRequest;
use App\Models\Activity;
use App\Models\EccdRecord;
use App\Models\Student;
use App\Models\User;
use App\Modules\Attendance\Models\AttendanceSheet;
use App\Modules\Eccd\Enums\EvaluationStatus;
use App\Modules\SchoolYear\Enums\SchoolYearStatus;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Concerns\CreatesEccdFixtures;
use Tests\Feature\Concerns\CreatesPhaseThreeFixtures;
use Tests\TestCase;

class ActiveSchoolYearTest extends TestCase
{
    use CreatesEccdFixtures;
    use CreatesPhaseThreeFixtures;
    use RefreshDatabase;

    // Checks recording and CDW intake staging before activation, during the year and after closure.
    public function test_cdw_recording_requires_an_active_year_and_legacy_reads_still_work(): void
    {
        $cdw = User::create([
            'first_name' => 'Active', 'last_name' => 'CDW', 'email' => 'cdw@test.local',
            'password' => bcrypt('password123'), 'role' => 'teacher', 'is_active' => true,
        ]);
        $child = Student::create([
            'first_name' => 'Legacy', 'last_name' => 'Child', 'sex' => 'Male',
            'date_of_birth' => '2022-01-01', 'teacher_id' => $cdw->id, 'academic_year' => '2025-2026',
        ]);
        $day = '2026-06-01';
        $this->travelTo(Carbon::parse($day.' 10:00'));
        $activityData = [
            'title' => 'Sing together', 'type' => 'Music', 'day_of_week' => 'Monday',
            'start_time' => '09:00', 'end_time' => '10:00', 'target_mode' => 'section', 'week' => $day,
        ];
        $activity = Activity::create(['teacher_id' => $cdw->id, 'week_start' => $day] + $activityData);
        $pending = AccountRequest::create([
            'requested_by' => $cdw->id, 'first_name' => 'Old', 'last_name' => 'Request',
            'email' => 'withdraw@test.local', 'role' => 'parent', 'status' => 'pending',
        ]);
        $record = EccdRecord::create([
            'student_id' => $child->id, 'assessed_by' => $cdw->id, 'domain' => 'Gross Motor',
            'indicator' => 'Walks', 'age_group' => '3-5', 'status' => 'Not Yet', 'assessed_at' => $day,
        ]);
        $gated = [
            ['GET', '/teacher/eccd', []],
            ['GET', route('children.eccd.create', $child), []],
            ['POST', route('children.eccd.store', $child), $this->eccdDetails($day)],
            ['POST', '/teacher/activities', ['title' => 'Draw', 'day_of_week' => 'Tuesday'] + $activityData],
            ['PUT', "/teacher/activities/$activity->id", ['title' => 'Sing again'] + $activityData],
            ['PUT', "/teacher/activities/$activity->id/toggle", []],
            ['GET', "/teacher/activities/$activity->id/participation", []],
            ['PUT', "/teacher/activities/$activity->id/participation", ['participating' => [$child->id]]],
            ['POST', '/teacher/account-requests', ['first_name' => 'New', 'last_name' => 'Guardian', 'email' => 'new@test.local', 'role' => 'parent']],
            ['DELETE', "/teacher/account-requests/$pending->id", []],
            ['POST', '/teacher/accounts', $this->intake(['first_name' => 'New', 'last_name' => 'Child', 'date_of_birth' => '2022-02-03'])],
        ];

        $this->actingAs($cdw)->withCookie('kidlink_device_token', 'school-year-test-browser');
        $this->post('/teacher/attendance', ['date' => $day, 'attendance' => [$child->id => 'Present']])
            ->assertRedirectToRoute('teacher.dashboard')->assertSessionHas('active_school_year_notice');
        foreach ($gated as [$method, $url, $input]) {
            $this->call($method, $url, $input, $this->prepareCookiesForRequest())->assertRedirectToRoute('teacher.dashboard')
                ->assertSessionHas('active_school_year_notice', __('school_year.gate_notice'));
        }
        $this->get('/teacher/dashboard')->assertOk()->assertSee(__('school_year.gate_notice'))->assertSee(__('school_year.no_active'));
        $this->get('/teacher/attendance?date='.$day)->assertOk();
        $this->get('/teacher/activities?week='.$day)->assertOk()->assertSee('Sing together');
        $this->get('/teacher/accounts')->assertOk()->assertSee('Legacy');
        $this->assertDatabaseCount('attendance', 0);
        $this->assertDatabaseCount('activities', 1);
        $this->assertDatabaseCount('account_requests', 1);
        $this->assertDatabaseCount('students', 1);

        $year = $this->createActiveSchoolYear();
        $section = $this->section($year, $cdw);
        $child->enrollments()->create([
            'section_id' => $section->id, 'school_year_id' => $year->id, 'enrolled_on' => $day,
            'age_months_at_start' => 52, 'eligibility' => 'eligible',
        ]);
        $this->put(route('teacher.attendance.draft.save'), [
            'section_id' => $section->id, 'date' => $day, 'revision' => 0, 'marks' => [$child->id => ['status' => 'Present']],
        ])->assertRedirect()->assertSessionHasNoErrors();
        $sheet = AttendanceSheet::sole();
        $review = $this->get(route('teacher.attendance.sheets.review', $sheet))->assertOk();
        $this->post(route('teacher.attendance.sheets.submit', $sheet), ['review_token' => $review->viewData('reviewToken')])
            ->assertRedirectToRoute('teacher.attendance.sheets.show', $sheet);
        foreach ($gated as [$method, $url, $input]) {
            $response = $this->call($method, $url, $input, $this->prepareCookiesForRequest())->assertSessionHasNoErrors();
            if ($method === 'GET') {
                $response->assertOk()->assertSee('SY 2026-2027');
            } else {
                $response->assertRedirect();
                $this->assertNotSame(route('teacher.dashboard'), $response->headers->get('Location'));
            }
        }

        $this->assertDatabaseHas('attendance', ['student_id' => $child->id, 'status' => 'Present']);
        $this->assertSame('Not Yet', $record->refresh()->status);
        $this->assertDatabaseHas('eccd_evaluations', [
            'student_id' => $child->id, 'school_year_id' => $year->id, 'status' => EvaluationStatus::Draft->value,
        ]);
        $this->assertSame('Sing again', $activity->refresh()->title);
        $this->assertTrue($activity->is_completed);
        $this->assertDatabaseHas('activity_attendance', ['activity_id' => $activity->id, 'student_id' => $child->id]);
        $this->assertDatabaseHas('account_requests', ['email' => 'new@test.local', 'status' => 'pending']);
        $this->assertModelMissing($pending);
        $this->assertDatabaseHas('account_requests', ['first_name' => 'New', 'last_name' => 'Child', 'role' => 'student', 'status' => 'pending']);
        $this->assertDatabaseMissing('students', ['first_name' => 'New']);

        $year->update(['status' => SchoolYearStatus::Closed]);
        $this->get('/teacher/eccd')->assertRedirectToRoute('teacher.dashboard');
        $this->post(route('children.eccd.store', $child), $this->eccdDetails($day))->assertRedirectToRoute('teacher.dashboard');
        $this->get('/teacher/attendance?date='.$day)->assertOk();
        $this->get(route('teacher.attendance.sheets.show', $sheet))->assertOk();
    }

    // Shares one active-year query between recording middleware and the rendered layout.
    public function test_active_year_is_queried_once_per_request(): void
    {
        $cdw = User::create([
            'first_name' => 'Test', 'last_name' => 'CDW', 'email' => 'cdw@test.local',
            'password' => bcrypt('password123'), 'role' => 'teacher', 'is_active' => true,
        ]);
        $year = $this->createActiveSchoolYear();
        DB::enableQueryLog();

        $this->actingAs($cdw)->get('/teacher/eccd')->assertOk()->assertSee('SY 2026-2027');
        $this->assertCount(1, collect(DB::getQueryLog())->where('query', 'select * from "school_years" where "status" = ? limit 1'));

        DB::flushQueryLog();
        $year->update(['status' => SchoolYearStatus::Closed]);
        $this->get('/teacher/eccd')->assertRedirectToRoute('teacher.dashboard');
        $this->assertCount(1, collect(DB::getQueryLog())->where('query', 'select * from "school_years" where "status" = ? limit 1'));
        DB::disableQueryLog();
    }
}
