<?php

namespace App\Providers;

use App\Database\RetryingPostgresConnection;
use App\Games\GameLevels;
use App\Modules\Attendance\Events\AttendanceSubmitted;
use App\Modules\Eccd\Events\EccdEvaluationFinalized;
use App\Modules\Expert\Listeners\RunAfterAttendance;
use App\Modules\Expert\Listeners\RunAfterEvaluation;
use App\Modules\Expert\Models\ExpertRecommendation;
use App\Modules\Expert\Models\ExpertRule;
use App\Modules\Expert\Policies\ExpertRecommendationPolicy;
use App\Modules\Expert\Policies\ExpertRulePolicy;
use App\Models\Announcement;
use App\Modules\Notifications\Listeners\SendNotifications;
use App\Modules\Notifications\Policies\AnnouncementPolicy;
use App\Modules\Notifications\Policies\NotificationPolicy;
use Illuminate\Notifications\DatabaseNotification;
use App\Modules\SchoolYear\ActiveSchoolYear;
use App\Support\Database\PdoDrivers;
use Illuminate\Contracts\View\View as LayoutView;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    // Registers shared services and the game definition cache.
    public function register(): void
    {
        $this->app->singleton(PdoDrivers::class);
        $this->app->singleton(GameLevels::class);
    }

    // Registers domain event listeners, access policies, the database resolver and layout data.
    public function boot(): void
    {
        Paginator::defaultView('vendor.pagination.kidlink');
        Paginator::defaultSimpleView('vendor.pagination.kidlink');
        Gate::policy(ExpertRecommendation::class, ExpertRecommendationPolicy::class);
        Gate::policy(ExpertRule::class, ExpertRulePolicy::class);
        Event::listen(EccdEvaluationFinalized::class, RunAfterEvaluation::class);
        Event::listen(AttendanceSubmitted::class, RunAfterAttendance::class);
        Gate::policy(Announcement::class, AnnouncementPolicy::class);
        Gate::policy(DatabaseNotification::class, NotificationPolicy::class);
        Event::subscribe(SendNotifications::class);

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

        View::composer('auth.login',
            // Supplies the public sign-in subtitle with the current school year.
            function (LayoutView $view): void {
                $view->with('activeSchoolYear', $this->app->make(ActiveSchoolYear::class)->get());
            });
    }
}
