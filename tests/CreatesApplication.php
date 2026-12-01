<?php

namespace Tests;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use RuntimeException;

trait CreatesApplication
{
    // Boots Laravel with PHPUnit settings and a dedicated environment file.
    public function createApplication(): Application
    {
        $app = require __DIR__.'/../bootstrap/app.php';
        $app->loadEnvironmentFrom('.env.testing');

        if ($app->configurationIsCached()) {
            throw new RuntimeException('PHPUnit requires uncached application configuration.');
        }

        $app->make(Kernel::class)->bootstrap();

        return $app;
    }
}
