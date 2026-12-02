<?php

namespace App\Providers;

use App\Database\RetryingPostgresConnection;
use App\Modules\Attendance\Events\AttendanceSubmitted;
use App\Modules\Eccd\Events\EccdEvaluationFinalized;
use App\Modules\Expert\Listeners\RunAfterAttendance;
use App\Modules\Expert\Listeners\RunAfterEvaluation;
use App\Modules\Expert\Models\ExpertRecommendation;
use App\Modules\Expert\Models\ExpertRule;
use App\Modules\Expert\Policies\ExpertRecommendationPolicy;
use App\Modules\Expert\Policies\ExpertRulePolicy;
use App\Modules\SchoolYear\ActiveSchoolYear;
use App\Support\Database\PdoDrivers;
use Illuminate\Contracts\View\View as LayoutView;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PdoDrivers::class);
    }

    // Registers expert events and policies alongside the database resolver and layout data.
    public function boot(): void
    {
        Gate::policy(ExpertRecommendation::class, ExpertRecommendationPolicy::class);
        Gate::policy(ExpertRule::class, ExpertRulePolicy::class);
        Event::listen(EccdEvaluationFinalized::class, RunAfterEvaluation::class);
        Event::listen(AttendanceSubmitted::class, RunAfterAttendance::class);

        Connection::resolverFor('pgsql',
            // Keeps the existing PostgreSQL connection retry behavior.
            function ($connection, $database, $prefix, $config) {
                return new RetryingPostgresConnection(
                    $connection,
                    $database,
                    $prefix,
                    $config,
                    $this->app->make(PdoDrivers::class),
                );
            });

        View::composer('layouts.*',
            // Uses the same request-local lookup as the dashboard and recording middleware.
            function (LayoutView $view): void {
                $view->with('activeSchoolYear', auth()->check() ? $this->app->make(ActiveSchoolYear::class)->get() : null);
            });
    }
}
