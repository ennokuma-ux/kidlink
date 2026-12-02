<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Admin\AnalyticsController as AdminAnalyticsController;
use App\Http\Controllers\Admin\AccountRequestController as AdminAccountRequestController;
use App\Http\Controllers\Teacher\DashboardController as TeacherDashboardController;
use App\Http\Controllers\Teacher\StudentController as TeacherStudentController;
use App\Http\Controllers\Teacher\ActivityController as TeacherActivityController;
  use App\Http\Controllers\AnnouncementController;
  use App\Http\Controllers\AnnouncementCommentController;
  use App\Http\Controllers\AnnouncementPollController;
use App\Http\Controllers\Teacher\SettingsController as TeacherSettingsController;
use App\Http\Controllers\Teacher\GameAssignmentController as TeacherGameAssignmentController;
use App\Http\Middleware\EnsureGameAssigned;
use App\Http\Middleware\PreventDuplicateSubmission;
use App\Http\Middleware\PreventConcurrentActivityAccess;
use App\Http\Controllers\Parent\DashboardController as ParentDashboardController;
use App\Http\Controllers\Student\Games\ShapesGameController;
use App\Http\Controllers\Student\Games\ColorsGameController;
use App\Http\Controllers\Student\Games\ColorVisionGameController;
use App\Http\Controllers\Student\Games\ColorsSortGameController;
use App\Http\Controllers\Student\Games\LettersGameController;
use App\Http\Controllers\Student\Games\AnimalsGameController;

use App\Http\Controllers\Student\Games\AnimalsMatchGameController;
use App\Http\Controllers\Student\Games\ShapesBingoGameController;
use App\Http\Controllers\Student\Games\NumbersGameController;
use App\Http\Controllers\Student\Games\WhatsMissingGameController;
use App\Http\Controllers\Parent\ResultsController as ParentResultsController;
use App\Http\Controllers\Parent\AttendanceController as ParentAttendanceController;
use App\Http\Controllers\Student\HomeController as StudentHomeController;
use App\Http\Controllers\Student\GameController as StudentGameController;
use App\Http\Controllers\Student\ScoreController as StudentScoreController;
use App\Http\Controllers\ChildModeController;
use App\Models\AccountRequest;
use App\Models\Student;
use App\Modules\Attendance\Http\Controllers\AdminCorrectionController;
use App\Modules\Attendance\Http\Controllers\AttendanceReportController;
use App\Modules\Attendance\Http\Controllers\TeacherAttendanceController;
use App\Modules\Attendance\Http\Controllers\TeacherCorrectionController;
use App\Modules\Attendance\Models\AttendanceCorrection;
use App\Modules\Attendance\Models\AttendanceSheet;
use App\Modules\Audit\Http\Controllers\AuditLogController;
use App\Modules\Audit\Models\AuditLog;
use App\Modules\Eccd\Http\Controllers\AdminEccdController;
use App\Modules\Eccd\Http\Controllers\ChildEccdController;
use App\Modules\Eccd\Http\Controllers\EccdChecklistController;
use App\Modules\Eccd\Http\Controllers\EccdDetailsController;
use App\Modules\Eccd\Http\Controllers\EccdResultsController;
use App\Modules\Eccd\Http\Controllers\ParentMilestonesController;
use App\Modules\Eccd\Models\EccdEvaluation;
use App\Modules\Expert\Http\Controllers\ExpertRuleController;
use App\Modules\Expert\Http\Controllers\RecommendationController;
use App\Modules\Enrollment\Http\Controllers\AdminEnrollmentController;
use App\Modules\Enrollment\Http\Controllers\EnrollmentController;
use App\Modules\Enrollment\Http\Controllers\EnrollmentCsvController;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Enrollment\Models\EnrollmentImport;
use App\Modules\Profiling\Http\Controllers\AccountIntakeController;
use App\Modules\Profiling\Http\Controllers\ChildHistoryController;
use App\Modules\Profiling\Http\Controllers\ChildPhotoController;
use App\Modules\Profiling\Http\Controllers\ChildProfileController;
use App\Modules\Profiling\Http\Controllers\GuardianController;
use App\Modules\Profiling\Http\Controllers\ParentProfileController;
use App\Modules\SchoolYear\Http\Controllers\CalendarDayController;
use App\Modules\SchoolYear\Http\Controllers\CenterSettingsController;
use App\Modules\Notifications\Http\Controllers\NotificationController;
use App\Modules\Notifications\Http\Controllers\NotificationPreferenceController;
use App\Modules\SchoolYear\Http\Controllers\DashboardController as AdminDashboardController;
use App\Modules\SchoolYear\Http\Controllers\SchoolYearController;
use App\Modules\SchoolYear\Http\Controllers\SectionController;
use App\Modules\SchoolYear\Models\CenterSetting;
use App\Modules\SchoolYear\Models\SchoolYear;

Route::get('/', function () {
    return view('landing');
})->name('home');

// Shows the component gallery in local and PHPUnit environments.
Route::get('/ui-kit', function (): \Illuminate\Contracts\View\View {
    abort_unless(app()->environment('local', 'testing'), 404);

    return view('ui-kit');
})->name('ui-kit');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login']);
});

Route::post('/logout', [LogoutController::class, 'logout'])->name('logout');

Route::get('/children/{student}/photo', [ChildPhotoController::class, 'show'])->can('viewPhoto', 'student')->name('children.photo');

// Registers staff profiles, private photo management, guardians and intake history.
Route::middleware(['auth', 'active', 'role:teacher,super_admin'])->prefix('children/{student}')->name('children.')->group(function (): void {
    Route::get('/', [ChildProfileController::class, 'show'])->can('view', 'student')->name('show');
    Route::get('/edit', [ChildProfileController::class, 'edit'])->can('update', 'student')->name('edit');
    Route::put('/', [ChildProfileController::class, 'update'])->name('update');
    Route::post('/photo', [ChildPhotoController::class, 'store'])->name('photo.store');
    Route::delete('/photo', [ChildPhotoController::class, 'destroy'])->can('update', 'student')->name('photo.destroy');
    Route::get('/attendance', [ChildHistoryController::class, 'attendance'])->can('view', 'student')->name('attendance');
    Route::get('/eccd', [ChildEccdController::class, 'show'])->can('view', 'student')->name('eccd');

    Route::get('/guardians', [GuardianController::class, 'index'])->can('view', 'student')->name('guardians.index');
    Route::get('/guardians/create', [GuardianController::class, 'create'])->can('update', 'student')->name('guardians.create');
    Route::post('/guardians', [GuardianController::class, 'store'])->name('guardians.store');
    Route::get('/guardians/{guardian}/edit', [GuardianController::class, 'edit'])->can('update', ['guardian', 'student'])->name('guardians.edit');
    Route::put('/guardians/{guardian}', [GuardianController::class, 'update'])->name('guardians.update');
    Route::post('/guardians/{guardian}/link', [GuardianController::class, 'link'])->name('guardians.link');
    Route::delete('/guardians/{guardian}/link', [GuardianController::class, 'unlink'])->can('manageLink', ['guardian', 'student'])->name('guardians.unlink');
    Route::delete('/guardians/{guardian}', [GuardianController::class, 'destroy'])->can('update', ['guardian', 'student'])->name('guardians.destroy');

    Route::get('/enrollments', [EnrollmentController::class, 'index'])->can('view', 'student')->name('enrollments.index');
    Route::get('/enrollments/create', [EnrollmentController::class, 'create'])->can('create', [Enrollment::class, 'student'])->name('enrollments.create');
    Route::post('/enrollments', [EnrollmentController::class, 'store'])->name('enrollments.store');
    Route::get('/enrollments/{enrollment}', [EnrollmentController::class, 'show'])->can('view', ['enrollment', 'student'])->name('enrollments.show');
    Route::get('/enrollments/{enrollment}/edit', [EnrollmentController::class, 'edit'])->can('update', ['enrollment', 'student'])->name('enrollments.edit');
    Route::put('/enrollments/{enrollment}', [EnrollmentController::class, 'update'])->name('enrollments.update');
});

// Starts an official draft for the CDW's child in an active school year.
Route::middleware(['auth', 'active', 'role:teacher', 'active-school-year'])->prefix('children/{student}/eccd')->name('children.eccd.')->group(function (): void {
    Route::get('/start', [EccdDetailsController::class, 'create'])->name('create');
    Route::post('/', [EccdDetailsController::class, 'store'])->name('store');
});

// Registers the CDW's draft, checklist, and finalization workflow.
Route::middleware(['auth', 'active', 'role:teacher', 'active-school-year'])->prefix('eccd/evaluations/{evaluation}')->name('eccd.evaluations.')->group(function (): void {
    Route::get('/details', [EccdDetailsController::class, 'edit'])->can('update', 'evaluation')->name('edit');
    Route::put('/details', [EccdDetailsController::class, 'update'])->name('update');
    Route::put('/start-point', [EccdDetailsController::class, 'startPoint'])->name('start-point');
    Route::get('/checklist/{domain?}', [EccdChecklistController::class, 'show'])->can('update', 'evaluation')->name('checklist');
    Route::put('/items/{item}', [EccdChecklistController::class, 'mark'])->name('mark');
    Route::delete('/items/{item}', [EccdChecklistController::class, 'undo'])->name('undo');
    Route::get('/review', [EccdChecklistController::class, 'review'])->can('update', 'evaluation')->name('review');
    Route::post('/finalize', [EccdChecklistController::class, 'finalize'])->name('finalize');
});

// Registers recommendation review for the assigned CDW.
Route::middleware(['auth', 'active', 'role:teacher'])->prefix('teacher/recommendations')->name('teacher.recommendations.')->group(function (): void {
    Route::get('/', [RecommendationController::class, 'index'])->name('index');
    Route::post('/{recommendation}/accept', [RecommendationController::class, 'accept'])->name('accept');
    Route::post('/{recommendation}/dismiss', [RecommendationController::class, 'dismiss'])->name('dismiss');
});

// Registers the Super Admin's read-only recommendations and rule controls.
Route::middleware(['auth', 'active', 'role:super_admin'])->prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/recommendations', [RecommendationController::class, 'index'])->name('recommendations.index');
    Route::get('/expert/rules', [ExpertRuleController::class, 'index'])->name('expert.rules');
    Route::patch('/expert/rules/{rule}', [ExpertRuleController::class, 'toggle'])->name('expert.toggle');
    Route::post('/expert/run', [ExpertRuleController::class, 'run'])->name('expert.run');
});

// Lets authorized staff read and print each finalized official assessment.
Route::middleware(['auth', 'active', 'role:teacher,super_admin'])->prefix('eccd/evaluations/{evaluation}')->name('eccd.evaluations.')->group(function (): void {
    Route::get('/results', [EccdResultsController::class, 'show'])->can('results', 'evaluation')->name('results');
    Route::get('/print', [EccdResultsController::class, 'print'])->can('results', 'evaluation')->name('print');
});

// Registers section schedules, referral links, and administrative reopening.
Route::middleware(['auth', 'active', 'role:super_admin'])->prefix('admin/eccd')->name('admin.eccd.')->group(function (): void {
    Route::get('/', [AdminEccdController::class, 'index'])->can('overview', EccdEvaluation::class)->name('index');
    Route::get('/sections/{section}', [AdminEccdController::class, 'index'])->can('overview', EccdEvaluation::class)->name('section');
    Route::post('/evaluations/{evaluation}/reopen', [AdminEccdController::class, 'reopen'])->name('reopen');
});

// Language preference. POST, because it writes session state, and it is open to
// guests so the landing and login screens can be switched too. Anything not in
// the configured list is ignored rather than reaching App::setLocale().
Route::post('/language', function (Illuminate\Http\Request $request) {
    $locale = $request->input('locale');

    if (! array_key_exists($locale, config('app.supported_locales', []))) {
        return back();
    }

    $request->session()->put('locale', $locale);

    // Mirrored into a long-lived cookie so the choice survives the session
    // ending; SetLocale reads the session first, so this is only the fallback.
    return redirect()->back()->withCookie(
        Illuminate\Support\Facades\Cookie::forever('locale', $locale)
    );
})->name('language.switch');

// Touches the session so a page left open on a desk does not go stale, and hands
// back the current CSRF token so long-lived pages can pick up a rotated one.
// Deliberately outside the auth/role groups: a guest session is worth refreshing
// too, and this must never 419 on its own.
Route::get('/session/keep-alive', function (Illuminate\Http\Request $request) {
    $request->session()->put('last_seen_at', time());

    return response()->json([
        'token' => csrf_token(),
        'expires_in' => config('session.lifetime') * 60,
    ]);
})->name('session.keep-alive');

// Registers the signed-in home and role shortcuts.
Route::middleware(['auth', 'active'])->group(function (): void {
    // Opens the home page for the authenticated role.
    Route::get('/dashboard', function () {
        $user = auth()->user();
        return match ($user->role) {
            'super_admin' => redirect()->route('admin.dashboard'),
            'teacher' => redirect()->route('teacher.dashboard'),
            'parent' => redirect()->route('parent.dashboard'),
            'student' => redirect()->route('student.home'),
            default => redirect('/'),
        };
    })->name('dashboard');

    Route::middleware('role:teacher')->get('/teacher', fn () => redirect()->route('teacher.dashboard'));
    Route::middleware('role:parent')->get('/parent', fn () => redirect()->route('parent.dashboard'));
    Route::middleware('role:student')->get('/student', fn () => redirect()->route('student.home'));
});

// Registers the Super Admin's home, account management and school configuration.
Route::middleware(['auth', 'active', 'role:super_admin', PreventDuplicateSubmission::class])->prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/', AdminDashboardController::class)->can('manage', SchoolYear::class)->name('dashboard');
    Route::get('/analytics', [AdminAnalyticsController::class, 'index'])->name('analytics.index');
    Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
    Route::get('/users/picker/{kind}', [AdminUserController::class, 'picker'])->name('users.picker');
    Route::get('/users/{user}/selections', [AdminUserController::class, 'selections'])->name('users.selections');
    Route::post('/users', [AdminUserController::class, 'store'])->name('users.store');
    Route::put('/users/{user}', [AdminUserController::class, 'update'])->name('users.update');
    Route::put('/users/{user}/archive', [AdminUserController::class, 'archive'])->name('users.archive');

    Route::get('/account-requests', [AdminAccountRequestController::class, 'index'])->name('account-requests.index');
    Route::post('/account-requests/{accountRequest}/approve', [AdminAccountRequestController::class, 'approve'])->can('review', AccountRequest::class)->name('account-requests.approve');
    Route::post('/account-requests/{accountRequest}/reject', [AdminAccountRequestController::class, 'reject'])->can('review', AccountRequest::class)->name('account-requests.reject');

    Route::get('/children', [ChildProfileController::class, 'index'])->can('viewAny', Student::class)->name('children.index');
    Route::get('/enrollments/needs-review', [AdminEnrollmentController::class, 'needsReview'])->can('viewAny', Enrollment::class)->name('enrollments.needs-review');
    Route::get('/enrollments/import', [EnrollmentCsvController::class, 'create'])->can('create', EnrollmentImport::class)->name('enrollment-imports.create');
    Route::get('/enrollments/import/template', [EnrollmentCsvController::class, 'template'])->can('create', EnrollmentImport::class)->name('enrollment-imports.template');
    Route::post('/enrollments/import', [EnrollmentCsvController::class, 'store'])->name('enrollment-imports.store');
    Route::get('/enrollments/import/{batch}', [EnrollmentCsvController::class, 'show'])->whereUuid('batch')->can('view', 'batch')->name('enrollment-imports.show');
    Route::post('/enrollments/import/{batch}/confirm', [EnrollmentCsvController::class, 'confirm'])->whereUuid('batch')->can('view', 'batch')->name('enrollment-imports.confirm');

    // Registers the school-year lifecycle and year-scoped section and calendar routes.
    Route::middleware('can:manage,'.SchoolYear::class)->prefix('school-years')->name('school-years.')->scopeBindings()->group(function (): void {
        Route::get('/', [SchoolYearController::class, 'index'])->name('index');
        Route::post('/', [SchoolYearController::class, 'store'])->name('store');
        Route::get('/{schoolYear}', [SchoolYearController::class, 'show'])->name('show');
        Route::get('/{schoolYear}/enrollments', [AdminEnrollmentController::class, 'index'])->name('enrollments.index');
        Route::get('/{schoolYear}/enrollments/unplaced', [AdminEnrollmentController::class, 'unplaced'])->name('enrollments.unplaced');
        Route::post('/{schoolYear}/enrollments/unplaced', [AdminEnrollmentController::class, 'place'])->name('enrollments.place');
        Route::post('/{schoolYear}/activate', [SchoolYearController::class, 'activate'])->name('activate');
        Route::post('/{schoolYear}/close', [SchoolYearController::class, 'close'])->name('close');

        Route::get('/{schoolYear}/sections/create', [SectionController::class, 'form'])->name('sections.create');
        Route::get('/{schoolYear}/sections/{section}/edit', [SectionController::class, 'form'])->name('sections.edit');
        Route::get('/{schoolYear}/cdws', [SectionController::class, 'cdws'])->name('cdws.index');
        Route::post('/{schoolYear}/sections', [SectionController::class, 'save'])->name('sections.store');
        Route::put('/{schoolYear}/sections/{section}', [SectionController::class, 'save'])->name('sections.update');
        Route::delete('/{schoolYear}/sections/{section}', [SectionController::class, 'destroy'])->name('sections.destroy');

        Route::get('/{schoolYear}/calendar/create', [CalendarDayController::class, 'form'])->name('calendar.create');
        Route::get('/{schoolYear}/calendar/{calendarDay}/edit', [CalendarDayController::class, 'form'])->name('calendar.edit');
        Route::post('/{schoolYear}/calendar', [CalendarDayController::class, 'save'])->name('calendar.store');
        Route::put('/{schoolYear}/calendar/{calendarDay}', [CalendarDayController::class, 'save'])->name('calendar.update');
        Route::delete('/{schoolYear}/calendar/{calendarDay}', [CalendarDayController::class, 'destroy'])->name('calendar.destroy');
    });

    Route::get('/center-settings', [CenterSettingsController::class, 'edit'])->can('manage', CenterSetting::class)->name('center-settings.edit');
    Route::put('/center-settings', [CenterSettingsController::class, 'update'])->can('manage', CenterSetting::class)->name('center-settings.update');
    Route::get('/audit-logs', [AuditLogController::class, 'index'])->can('viewAny', AuditLog::class)->name('audit-logs.index');
});

// Registers CDW pages and operations that can be used before a school year is active.
Route::middleware(['auth', 'active', 'role:teacher', PreventDuplicateSubmission::class, PreventConcurrentActivityAccess::class])->prefix('teacher')->name('teacher.')->group(function (): void {
    Route::get('/dashboard', [TeacherDashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/partials/{name}', [TeacherDashboardController::class, 'partial'])
        ->whereIn('name', TeacherDashboardController::PARTIALS)
        ->name('dashboard.partial');
    Route::get('/accounts', [TeacherStudentController::class, 'index'])->name('accounts.index');
    Route::get('/account-requests/create', [AccountIntakeController::class, 'create'])->can('create', AccountRequest::class)->name('account-requests.create');
    Route::put('/accounts/{student}', [TeacherStudentController::class, 'toggleActive'])->name('accounts.toggle');
    Route::put('/accounts/parent/{user}', [TeacherStudentController::class, 'toggleParentActive'])->name('accounts.parent.toggle');
    // Keeps the activity page lock alive while the planner is open.
    Route::post('/activities/lock/heartbeat', fn () => response()->json(['ok' => true]))->name('activities.lock.heartbeat');
    // Releases the activity page lock when the planner is closed.
    Route::post('/activities/lock/release', fn () => response()->json(['ok' => true]))->name('activities.lock.release');
    Route::get('/activities', [TeacherActivityController::class, 'index'])->name('activities.index');
    Route::delete('/activities/{activity}', [TeacherActivityController::class, 'destroy'])->name('activities.destroy');
    Route::get('/game-assignments', [TeacherGameAssignmentController::class, 'index'])->name('game-assignments.index');
    Route::put('/game-assignments/class', [TeacherGameAssignmentController::class, 'updateClass'])->name('game-assignments.class.update');
    Route::put('/game-assignments/students/{student}', [TeacherGameAssignmentController::class, 'updateStudent'])->name('game-assignments.student.update');
    Route::get('/analytics', [TeacherDashboardController::class, 'index'])
        ->name('analytics.index');
    Route::get('/settings', [TeacherSettingsController::class, 'index'])->name('settings.index');
    Route::put('/settings/profile', [TeacherSettingsController::class, 'updateProfile'])->name('settings.profile');
    Route::put('/settings/password', [TeacherSettingsController::class, 'updatePassword'])->name('settings.password');
});

// Checks activation before CDW recording, duplicate detection and activity locks.
Route::middleware(['auth', 'active', 'role:teacher', 'active-school-year', PreventDuplicateSubmission::class, PreventConcurrentActivityAccess::class])->prefix('teacher')->name('teacher.')->group(function (): void {
    Route::get('/eccd', [ChildEccdController::class, 'index'])->name('eccd.index');
    Route::post('/activities', [TeacherActivityController::class, 'store'])->name('activities.store');
    Route::put('/activities/{activity}', [TeacherActivityController::class, 'update'])->name('activities.update');
    Route::put('/activities/{activity}/toggle', [TeacherActivityController::class, 'toggleComplete'])->name('activities.toggle');
    Route::get('/activities/{activity}/participation', [TeacherActivityController::class, 'participation'])->name('activities.participation');
    Route::put('/activities/{activity}/participation', [TeacherActivityController::class, 'saveParticipation'])->name('activities.participation.save');
    Route::post('/account-requests', [AccountIntakeController::class, 'store'])->name('account-requests.store');
    Route::delete('/account-requests/{accountRequest}', [AccountIntakeController::class, 'destroy'])->name('account-requests.cancel');
    Route::post('/accounts', [AccountIntakeController::class, 'store'])->name('accounts.store');
});

// Registers CDW attendance reads and historical corrections independently of recording.
Route::middleware(['auth', 'active', 'role:teacher', PreventConcurrentActivityAccess::class])->prefix('teacher/attendance')->name('teacher.attendance.')->group(function (): void {
    Route::get('/', [TeacherAttendanceController::class, 'index'])->can('browse', AttendanceSheet::class)->name('index');
    Route::get('/history', [TeacherAttendanceController::class, 'history'])->can('browse', AttendanceSheet::class)->name('history');
    Route::get('/sheets/{sheet}', [TeacherAttendanceController::class, 'show'])->can('view', 'sheet')->name('sheets.show');
    Route::get('/records/{attendance}/corrections', [TeacherCorrectionController::class, 'show'])->can('requestCorrection', 'attendance')->name('corrections.show');
    Route::post('/records/{attendance}/corrections', [TeacherCorrectionController::class, 'store'])->name('corrections.store');
});

// Gates draft writes and publication to a configured active school year.
Route::middleware(['auth', 'active', 'role:teacher', 'active-school-year', PreventConcurrentActivityAccess::class])->prefix('teacher/attendance')->name('teacher.attendance.')->group(function (): void {
    Route::post('/', [TeacherAttendanceController::class, 'save'])->name('store');
    Route::put('/draft', [TeacherAttendanceController::class, 'save'])->name('draft.save');
    Route::get('/sheets/{sheet}/review', [TeacherAttendanceController::class, 'review'])->can('view', 'sheet')->name('sheets.review');
    Route::post('/sheets/{sheet}/submit', [TeacherAttendanceController::class, 'submit'])->name('sheets.submit');
});

// Registers the Super Admin's correction decisions and printable reports.
Route::middleware(['auth', 'active', 'role:super_admin'])->prefix('admin/attendance')->name('admin.attendance.')->group(function (): void {
    Route::get('/corrections', [AdminCorrectionController::class, 'index'])->can('viewAny', AttendanceCorrection::class)->name('corrections.index');
    Route::post('/corrections/{correction}/approve', [AdminCorrectionController::class, 'approve'])->name('corrections.approve');
    Route::post('/corrections/{correction}/reject', [AdminCorrectionController::class, 'reject'])->name('corrections.reject');
    Route::get('/reports/daily', [AttendanceReportController::class, 'daily'])->can('report', AttendanceSheet::class)->name('reports.daily');
    Route::get('/reports/monthly', [AttendanceReportController::class, 'monthly'])->can('report', AttendanceSheet::class)->name('reports.monthly');
});

// Legacy path kept so existing bookmarks and links still land on Accounts.
Route::middleware(['auth', 'role:teacher'])
    ->get('/teacher/students', fn () => redirect()->route('teacher.accounts.index'));

  // Allows the same adult roles to open the board and see its bell.
  Route::middleware(['auth', 'active', 'role:'.implode(',', config('kidlink.ui.announcement_roles')), PreventDuplicateSubmission::class])->prefix('announcements')->name('announcements.')->group(function () {
    Route::get('/', [AnnouncementController::class, 'index'])->name('index');
    Route::post('/{announcement}/comments', [AnnouncementCommentController::class, 'store'])->name('comments.store');
    Route::delete('/{announcement}/comments/{comment}', [AnnouncementCommentController::class, 'destroy'])->name('comments.destroy');
    Route::post('/{announcement}/poll/vote', [AnnouncementPollController::class, 'vote'])->name('poll.vote');
  });

  // Posting is limited to admins and teachers. Parents can read but never write.
  Route::middleware(['auth', 'active', 'role:super_admin,admin,teacher'])->prefix('announcements')->name('announcements.')->group(function () {
    Route::get('/create', [AnnouncementController::class, 'create'])->name('create');
    // Do not apply PreventDuplicateSubmission to announcement publishing:
    // identical announcement text is valid and must be publishable more than once.
    Route::post('/', [AnnouncementController::class, 'store'])->name('store');
    // Only admins and teachers can see the archive. Defined before any
    // /{announcement} route so "archived" is never read as an id.
    Route::get('/archived', [AnnouncementController::class, 'archived'])->name('archived');
    Route::get('/sections', [AnnouncementController::class, 'sections'])->name('sections');
    Route::put('/{announcement}/archive', [AnnouncementController::class, 'archive'])->name('archive');
    Route::put('/{announcement}/pin', [AnnouncementController::class, 'pin'])->name('pin');
  });

Route::get('/announcements/{announcement}', [AnnouncementController::class, 'show'])
    ->middleware(['auth', 'active', 'role:super_admin,admin,teacher,parent,student'])->whereNumber('announcement')->name('announcements.show');

// Registers the signed-in inbox, its polling response and preference settings.
Route::middleware(['auth', 'active'])->prefix('notifications')->name('notifications.')->group(function (): void {
    Route::get('/', [NotificationController::class, 'index'])->name('index');
    Route::get('/summary', [NotificationController::class, 'summary'])->name('summary');
    Route::post('/read-all', [NotificationController::class, 'markAll'])->name('read-all');
    Route::post('/{id}/open', [NotificationController::class, 'open'])->whereUuid('id')->name('open');
    Route::get('/settings', [NotificationPreferenceController::class, 'edit'])->name('settings.edit');
    Route::put('/settings', [NotificationPreferenceController::class, 'update'])->name('settings.update');
});

// Provides the password form and submission without acquiring a parent page lock.
Route::middleware(['auth', 'active', 'role:parent'])->prefix('parent/password')->name('parent.password.')->group(function (): void {
    Route::get('/initial', [App\Http\Controllers\Parent\ProfileController::class, 'editInitialPassword'])->name('edit');
    Route::post('/initial', [App\Http\Controllers\Parent\ProfileController::class, 'updateInitialPassword'])->name('initial');
});

// Registers the parent's management and reporting pages.
Route::middleware(['auth', 'active', 'role:parent', PreventConcurrentActivityAccess::class])->prefix('parent')->name('parent.')->group(function () {
    Route::post('/page-lock/heartbeat', fn () => response()->json(['ok' => true]))->name('page-lock.heartbeat');
    Route::post('/page-lock/release', fn () => response()->json(['ok' => true]))->name('page-lock.release');
    Route::get('/dashboard', [ParentDashboardController::class, 'index'])->name('dashboard');
    Route::get('/analytics', [ParentDashboardController::class, 'index'])->name('analytics.index');
    Route::get('/results', [ParentResultsController::class, 'index'])->name('results.index');
    Route::get('/milestones', [ParentMilestonesController::class, 'index'])->name('milestones.index');
    Route::get('/attendance', [ParentAttendanceController::class, 'index'])->name('attendance.index');
    Route::get('/children', [ParentProfileController::class, 'children'])->name('children.index');
    Route::get('/children/{student}', [ParentProfileController::class, 'child'])->can('viewAsParent', 'student')->name('children.show');
    Route::get('/details', [ParentProfileController::class, 'edit'])->name('details.edit');
    Route::put('/details', [ParentProfileController::class, 'update'])->name('details.update');
});

Route::middleware(['auth', 'active', 'role:parent,teacher,admin,super_admin'])->prefix('child-mode')->name('child-mode.')->group(function () {
    Route::get('/accounts', [ChildModeController::class, 'accounts'])->name('accounts');
    Route::post('/enter/{student}', [ChildModeController::class, 'enter'])->name('enter');
});

// Requires a child session to open or submit the adult password form.
Route::middleware(['auth', 'role:student'])->prefix('child-mode')->name('child-mode.')->group(function (): void {
    Route::get('/exit', [ChildModeController::class, 'exitForm'])->name('exit-form');
    Route::post('/exit', [ChildModeController::class, 'exit'])->name('exit');
});

Route::middleware(['auth', 'active', 'role:parent,teacher,admin,super_admin'])
    ->post('/child-mode/set', [ChildModeController::class, 'set'])->name('child-mode.set');

Route::middleware(['auth', 'active', 'role:student'])->prefix('student')->name('student.')->group(function () {
    Route::get('/home', [StudentHomeController::class, 'index'])->name('home');
    Route::get('/stats', [StudentHomeController::class, 'stats'])->name('stats');
    Route::get('/game/{type}', [StudentGameController::class, 'show'])->middleware(EnsureGameAssigned::class)->name('game.show');
    Route::post('/save-score', [StudentScoreController::class, 'save'])->middleware(EnsureGameAssigned::class)->name('score.save');

    // Shapes Game
    Route::prefix('games/shapes')->middleware(EnsureGameAssigned::class.':shapes')->name('games.shapes.')->group(function () {
        Route::get('/', [ShapesGameController::class, 'stageSelect'])->name('stage-select');
        Route::get('/play/{level}', [ShapesGameController::class, 'play'])->name('play');
        Route::post('/submit/{level}', [ShapesGameController::class, 'submit'])->name('submit');
    });

    // Colors Game
    Route::prefix('games/colors')->middleware(EnsureGameAssigned::class.':colors')->name('games.colors.')->group(function () {
        Route::get('/', [ColorsGameController::class, 'stageSelect'])->name('stage-select');
        Route::get('/play/{level}', [ColorsGameController::class, 'play'])->name('play');
        Route::post('/submit/{level}', [ColorsGameController::class, 'submit'])->name('submit');
    });

    // Color Sort Game
    Route::prefix('games/colors-sort')->middleware(EnsureGameAssigned::class.':colors-sort')->name('games.colors-sort.')->group(function () {
        Route::get('/', [ColorsSortGameController::class, 'stageSelect'])->name('stage-select');
        Route::get('/play/{level}', [ColorsSortGameController::class, 'play'])->name('play');
        Route::post('/submit/{level}', [ColorsSortGameController::class, 'submit'])->name('submit');
    });

    // Color Check (color vision screening, same mechanics as Colors)
    Route::prefix('games/color-vision')->middleware(EnsureGameAssigned::class.':color-vision')->name('games.color-vision.')->group(function () {
        Route::get('/', [ColorVisionGameController::class, 'stageSelect'])->name('stage-select');
        Route::get('/play/{level}', [ColorVisionGameController::class, 'play'])->name('play');
        Route::post('/submit/{level}', [ColorVisionGameController::class, 'submit'])->name('submit');
    });

    // Letters Game
    Route::prefix('games/letters')->middleware(EnsureGameAssigned::class.':letters')->name('games.letters.')->group(function () {
        Route::get('/', [LettersGameController::class, 'stageSelect'])->name('stage-select');
        Route::get('/play/{level}', [LettersGameController::class, 'play'])->name('play');
        Route::post('/submit/{level}', [LettersGameController::class, 'submit'])->name('submit');
    });

    // Animals Game
    Route::prefix('games/animals')->middleware(EnsureGameAssigned::class.':animals')->name('games.animals.')->group(function () {
        Route::get('/', [AnimalsGameController::class, 'stageSelect'])->name('stage-select');
        Route::get('/play/{level}', [AnimalsGameController::class, 'play'])->name('play');
        Route::post('/submit/{level}', [AnimalsGameController::class, 'submit'])->name('submit');
    });

    // Animals Match Game
    Route::prefix('games/animals-match')->middleware(EnsureGameAssigned::class.':animals-match')->name('games.animals-match.')->group(function () {
        Route::get('/', [AnimalsMatchGameController::class, 'stageSelect'])->name('stage-select');
        Route::get('/play/{level}', [AnimalsMatchGameController::class, 'play'])->name('play');
        Route::post('/submit/{level}', [AnimalsMatchGameController::class, 'submit'])->name('submit');
    });

    // Shape Bingo Game
    Route::prefix('games/shapes-bingo')->middleware(EnsureGameAssigned::class.':shapes-bingo')->name('games.shapes-bingo.')->group(function () {
        Route::get('/', [ShapesBingoGameController::class, 'stageSelect'])->name('stage-select');
        Route::get('/play/{level}', [ShapesBingoGameController::class, 'play'])->name('play');
        Route::post('/submit/{level}', [ShapesBingoGameController::class, 'submit'])->name('submit');
    });

    // Numbers Game
    Route::prefix('games/numbers')->middleware(EnsureGameAssigned::class.':numbers')->name('games.numbers.')->group(function () {
        Route::get('/', [NumbersGameController::class, 'stageSelect'])->name('stage-select');
        Route::get('/play/{level}', [NumbersGameController::class, 'play'])->name('play');
        Route::post('/submit/{level}', [NumbersGameController::class, 'submit'])->name('submit');
    });

    // What's Missing? Game
    Route::prefix('games/whats-missing')->middleware(EnsureGameAssigned::class.':whats-missing')->name('games.whats-missing.')->group(function () {
        Route::get('/', [WhatsMissingGameController::class, 'stageSelect'])->name('stage-select');
        Route::get('/play/{level}', [WhatsMissingGameController::class, 'play'])->name('play');
        Route::post('/submit/{level}', [WhatsMissingGameController::class, 'submit'])->name('submit');
    });
});
