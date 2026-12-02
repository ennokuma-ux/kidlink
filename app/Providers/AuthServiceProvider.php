<?php

namespace App\Providers;

use App\Models\AccountRequest;
use App\Models\Attendance;
use App\Models\Student;
use App\Models\User;
use App\Modules\Attendance\Models\AttendanceCorrection;
use App\Modules\Attendance\Models\AttendanceSheet;
use App\Modules\Attendance\Policies\AttendanceCorrectionPolicy;
use App\Modules\Attendance\Policies\AttendancePolicy;
use App\Modules\Attendance\Policies\AttendanceSheetPolicy;
use App\Modules\Audit\Models\AuditLog;
use App\Modules\Audit\Policies\AuditLogPolicy;
use App\Modules\Eccd\Models\EccdEvaluation;
use App\Modules\Eccd\Policies\EccdEvaluationPolicy;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Enrollment\Models\EnrollmentImport;
use App\Modules\Enrollment\Policies\EnrollmentImportPolicy;
use App\Modules\Enrollment\Policies\EnrollmentPolicy;
use App\Modules\Profiling\Models\Guardian;
use App\Modules\Profiling\Policies\AccountRequestPolicy;
use App\Modules\Profiling\Policies\ChildPolicy;
use App\Modules\Profiling\Policies\GuardianPolicy;
use App\Modules\Profiling\Policies\ParentAccountPolicy;
use App\Modules\SchoolYear\Models\CenterSetting;
use App\Modules\SchoolYear\Models\SchoolYear;
use App\Modules\SchoolYear\Policies\CenterSettingPolicy;
use App\Modules\SchoolYear\Policies\SchoolYearPolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    protected $policies = [
        SchoolYear::class => SchoolYearPolicy::class,
        CenterSetting::class => CenterSettingPolicy::class,
        AuditLog::class => AuditLogPolicy::class,
        Student::class => ChildPolicy::class,
        User::class => ParentAccountPolicy::class,
        Guardian::class => GuardianPolicy::class,
        Enrollment::class => EnrollmentPolicy::class,
        EnrollmentImport::class => EnrollmentImportPolicy::class,
        AccountRequest::class => AccountRequestPolicy::class,
        Attendance::class => AttendancePolicy::class,
        AttendanceSheet::class => AttendanceSheetPolicy::class,
        AttendanceCorrection::class => AttendanceCorrectionPolicy::class,
        EccdEvaluation::class => EccdEvaluationPolicy::class,
    ];

    public function boot(): void
    {
    }
}
