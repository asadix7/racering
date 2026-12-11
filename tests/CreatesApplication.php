<?php

namespace Tests;

use Illuminate\Contracts\Console\Kernel;
use RuntimeException;

trait CreatesApplication
{
    /**
     * Creates the application.
     *
     * @return \Illuminate\Foundation\Application
     */
    public function createApplication()
    {
        $app = require __DIR__ . '/../bootstrap/app.php';

        $app->make(Kernel::class)->bootstrap();

        // second check against the resolved config, before any trait opens a transaction
        $connection = $app['config']->get('database.default');
        $database = (string) $app['config']->get("database.connections.{$connection}.database");
        if ($connection !== 'mysql' || !preg_match('/^atorit_(test|e2e)$/', $database)) {
            throw new RuntimeException("Refusing to test against database \"{$database}\" on \"{$connection}\".");
        }

        return $app;
    }
}
