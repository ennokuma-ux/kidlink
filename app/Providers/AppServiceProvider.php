<?php

namespace App\Providers;

use App\Database\RetryingPostgresConnection;
use App\Support\Database\PdoDrivers;
use Illuminate\Database\Connection;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PdoDrivers::class);
    }

    // Registers the PostgreSQL connection retry handler.
    public function boot(): void
    {
        Connection::resolverFor('pgsql', function ($connection, $database, $prefix, $config) {
            return new RetryingPostgresConnection(
                $connection,
                $database,
                $prefix,
                $config,
                $this->app->make(PdoDrivers::class),
            );
        });
    }
}
