<?php

namespace App\Providers;

use App\Modules\Audit\Models\AuditLog;
use App\Modules\Audit\Policies\AuditLogPolicy;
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
    ];

    public function boot(): void
    {
    }
}
