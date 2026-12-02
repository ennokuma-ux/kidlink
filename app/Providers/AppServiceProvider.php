<?php

namespace App\Providers;

use App\Database\RetryingPostgresConnection;
use App\Modules\SchoolYear\ActiveSchoolYear;
use App\Support\Database\PdoDrivers;
use Illuminate\Contracts\View\View as LayoutView;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PdoDrivers::class);
    }

    // Registers the database resolver and shares the active year with authenticated layouts.
    public function boot(): void
    {
        // Keeps the existing PostgreSQL connection retry behavior.
        Connection::resolverFor('pgsql', function ($connection, $database, $prefix, $config) {
            return new RetryingPostgresConnection(
                $connection,
                $database,
                $prefix,
                $config,
                $this->app->make(PdoDrivers::class),
            );
        });

        // Uses the same request-local lookup as the dashboard and recording middleware.
        View::composer('layouts.*', function (LayoutView $view): void {
            $view->with('activeSchoolYear', auth()->check() ? $this->app->make(ActiveSchoolYear::class)->get() : null);
        });
    }
}
