<?php

namespace Tests\Feature;

use App\Games\GameCatalog;
use App\Http\Controllers\Teacher\DashboardController;
use App\Models\Activity;
use App\Models\Attendance;
use App\Models\Student;
use App\Models\User;
use App\Modules\Attendance\Enums\SheetStatus;
use App\Modules\Attendance\Models\AttendanceSheet;
use App\Modules\Eccd\Enums\EvaluationStatus;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Exceptions\UrlGenerationException;
use Illuminate\Routing\Route as RegisteredRoute;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Feature\Concerns\CreatesEccdFixtures;
use Tests\TestCase;

class RouteSmokeTest extends TestCase
{
    use CreatesEccdFixtures;
    use RefreshDatabase;

    // Runs the route scan independently for each application role.
    public static function roles(): array
    {
        return [
            'super_admin' => ['super_admin'],
            'teacher' => ['teacher'],
            'parent' => ['parent'],
            'student' => ['student'],
        ];
    }

    #[DataProvider('roles')]
    // Reports all GET routes that return a server error for the authenticated role.
    public function test_role_routes_do_not_return_server_errors(string $role): void
    {
        $this->travelTo(Carbon::parse('2026-06-10 10:00'));
        $users = [];
        foreach (self::roles() as [$roleName]) {
            $users[$roleName] = $this->makeUser($roleName);
        }

        $section = array_keys(\App\Support\SectionPlacement::ranges())[0];
        $child = Student::create([
            'first_name' => 'Smoke',
            'last_name' => 'Child',
            'full_name' => 'Smoke Child',
            'sex' => 'Female',
            'teacher_id' => $users['teacher']->id,
            'parent_id' => $users['parent']->id,
            'user_id' => $users['student']->id,
            'class_name' => $section,
            'academic_year' => Student::currentAcademicYear(),
            'date_of_birth' => Student::dateOfBirthForSection($section),
            'enrolled_date' => today(),
            'is_active' => true,
        ]);
        $child->parents()->attach($users['parent']);

        $activity = Activity::create([
            'teacher_id' => $users['teacher']->id,
            'title' => 'Smoke Activity',
            'type' => 'Lesson',
            'day_of_week' => 'Monday',
            'start_time' => '09:00',
            'end_time' => '09:30',
            'week_start' => today()->startOfWeek(),
            'group_name' => $section,
        ]);

        $gameSlugs = array_column(GameCatalog::all(), 'slug');
        $this->assignCatalogGames($child);
        $schoolYear = $this->createActiveSchoolYear();
        $schoolSection = $schoolYear->sections()->create([
            'name' => 'Smoke Section', 'age_min_months' => 24, 'age_max_months' => 59, 'teacher_id' => $users['teacher']->id,
        ]);
        $calendarDay = $schoolYear->calendarDays()->create([
            'date' => '2026-06-01', 'title' => 'Opening day', 'type' => 'event',
        ]);
        $child->enrollments()->create([
            'school_year_id' => $schoolYear->id, 'section_id' => $schoolSection->id,
            'enrolled_on' => '2026-06-01', 'age_months_at_start' => 44, 'eligibility' => 'eligible',
        ]);
        $sheetFields = ['school_year_id' => $schoolYear->id, 'section_id' => $schoolSection->id];
        $submittedSheet = AttendanceSheet::create([
            'date' => today()->subDay(), 'status' => SheetStatus::Submitted, 'submitted_by' => $users['teacher']->id, 'submitted_at' => now(),
        ] + $sheetFields);
        $draftSheet = AttendanceSheet::create(['date' => today()] + $sheetFields);
        $draftSheet->draftMarks()->create(['student_id' => $child->id, 'status' => 'Present']);
        $attendance = Attendance::create([
            'student_id' => $child->id, 'date' => today()->subDay(), 'status' => 'Absent',
            'marked_by' => $users['teacher']->id, 'attendance_sheet_id' => $submittedSheet->id,
        ]);
        $evaluation = $this->storedEccdEvaluation($child, ['tested_on' => '2026-06-08']);
        $draftEvaluation = $this->storedEccdEvaluation($child, [
            'sequence' => 2, 'tested_on' => '2026-06-09', 'status' => EvaluationStatus::Draft,
        ]);

        $this->actingAs($users[$role])->withCookie('kidlink_device_token', 'route-smoke-browser');
        $fixtures = [
            'activity' => $activity,
            'level' => 1,
            'student' => $child,
            'user' => $users[$role],
            'schoolYear' => $schoolYear,
            'section' => $schoolSection,
            'calendarDay' => $calendarDay,
            'attendance' => $attendance,
            'sheet' => $submittedSheet,
            'draftSheet' => $draftSheet,
            'evaluation' => $evaluation,
            'draftEvaluation' => $draftEvaluation,
        ];
        $checked = 0;
        $failures = [];
        $skipped = [];

        foreach (Route::getRoutes() as $route) {
            if (! in_array('GET', $route->methods(), true) || ! $this->allowsRole($route, $role)) {
                continue;
            }

            $name = $route->getName() ?? $route->uri();
            foreach ($this->parameterSets($route, $fixtures, $gameSlugs) as $parameters) {
                try {
                    $url = URL::toRoute($route, $parameters, true);
                } catch (UrlGenerationException $exception) {
                    $skipped[] = "GET {$route->uri()} ({$name}) - {$exception->getMessage()}";

                    continue;
                }

                $response = $this->get($url);
                $checked++;
                $status = $response->getStatusCode();
                $requiresOk = str_starts_with($name, 'teacher.attendance.') || str_starts_with($name, 'admin.attendance.')
                    || str_starts_with($name, 'eccd.evaluations.') || str_starts_with($name, 'admin.eccd.')
                    || in_array($name, ['children.eccd', 'children.eccd.create', 'parent.milestones.index'], true);

                if ($status >= 500 || ($requiresOk && $status !== 200)) {
                    $exception = $response->baseResponse->exception ?? null;
                    $message = $exception ? ' - '.strtok($exception->getMessage(), "\r\n") : '';
                    $failures[] = "GET {$url} ({$name}) returned HTTP {$status}{$message}";
                }
            }
        }

        if ($skipped !== []) {
            fwrite(STDERR, "\nSkipped GET routes for {$role}\n".implode("\n", $skipped)."\n");
        }

        $this->assertGreaterThan(0, $checked, "No GET routes were exercised for {$role}.");
        $this->assertSame([], $failures, "Server errors for {$role}\n".implode("\n", $failures));
    }

    // Creates an active account that can reach its role-protected routes.
    private function makeUser(string $role): User
    {
        return User::create([
            'first_name' => 'Smoke',
            'last_name' => 'Account',
            'email' => "{$role}@smoke.test",
            'password' => Hash::make('smoke-test-password'),
            'role' => $role,
            'is_active' => true,
        ]);
    }

    // Reads the role list from the route middleware, including shared routes.
    private function allowsRole(RegisteredRoute $route, string $role): bool
    {
        foreach ($route->gatherMiddleware() as $middleware) {
            if (is_string($middleware) && str_starts_with($middleware, 'role:')
                && in_array($role, explode(',', substr($middleware, strlen('role:'))), true)) {
                return true;
            }
        }

        return false;
    }

    // Supplies model bindings and exercises the known dashboard and game variants.
    private function parameterSets(RegisteredRoute $route, array $fixtures, array $gameSlugs): iterable
    {
        $parameters = array_intersect_key($fixtures, array_flip($route->parameterNames()));
        if ($route->getName() === 'teacher.attendance.sheets.review') {
            $parameters['sheet'] = $fixtures['draftSheet'];
        }
        if (in_array($route->getName(), ['eccd.evaluations.edit', 'eccd.evaluations.checklist', 'eccd.evaluations.review'], true)) {
            $parameters['evaluation'] = $fixtures['draftEvaluation'];
        }
        $variants = match ($route->getName()) {
            'admin.analytics.index', 'teacher.dashboard', 'teacher.analytics.index' => ['scope', [null, 'all']],
            'teacher.dashboard.partial' => ['name', DashboardController::PARTIALS],
            'eccd.evaluations.checklist' => ['domain', [null, 'cognitive']],
            'student.game.show' => ['type', $gameSlugs],
            default => null,
        };

        if ($variants === null) {
            yield $parameters;

            return;
        }

        [$parameter, $values] = $variants;
        foreach ($values as $value) {
            yield $parameters + [$parameter => $value];
        }
    }
}
