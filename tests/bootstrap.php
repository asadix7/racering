<?php

// Safety gate: refuse to run any test unless the environment points at the throwaway test database.

require __DIR__ . '/../vendor/autoload.php';

$env = static fn (string $key): string => (string) ($_SERVER[$key] ?? $_ENV[$key] ?? getenv($key) ?: '');

$problems = [];
if ($env('APP_ENV') !== 'testing') {
    $problems[] = 'APP_ENV must be "testing"';
}
if ($env('DB_CONNECTION') !== 'mysql') {
    $problems[] = 'DB_CONNECTION must be "mysql"';
}
if ($env('DB_HOST') !== 'mysql-test') {
    $problems[] = 'DB_HOST must be "mysql-test"';
}
if (!preg_match('/^atorit_(test|e2e)$/', $env('DB_DATABASE'))) {
    $problems[] = 'DB_DATABASE must be atorit_test or atorit_e2e';
}
if ($env('DATABASE_URL') !== '') {
    $problems[] = 'DATABASE_URL must be empty (it overrides the settings above)';
}
if (is_file(__DIR__ . '/../bootstrap/cache/config.php')) {
    $problems[] = 'bootstrap/cache/config.php exists; a cached config ignores the test environment';
}

if ($problems) {
    fwrite(STDERR, "\nTests refused to start:\n - " . implode("\n - ", $problems)
        . "\n\nRun them with:\n  docker compose --env-file .env.testing -f docker-compose.test.yml run --rm php vendor/bin/phpunit\n\n");
    exit(1);
}
