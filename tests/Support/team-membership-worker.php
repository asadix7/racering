<?php

// Run only from the isolated PHPUnit environment; reuse its safety gate.
require __DIR__.'/../bootstrap.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\User;
use App\Services\Team\TeamMembershipExpiry;
use App\Services\Team\TeamMembershipService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

if (config('database.default') !== 'mysql' || config('database.connections.mysql.database') !== 'atorit_test') {
    throw new RuntimeException('Unsafe concurrency worker database.');
}
DB::statement('SET SESSION innodb_lock_wait_timeout = 10');
echo "READY\n";
flush();
if (trim((string) fgets(STDIN)) !== 'GO') {
    exit(2);
}

try {
    if ($argv[1] === 'expiry') {
        app(TeamMembershipExpiry::class)->run();
    } elseif ($argv[1] === 'accept') {
        app(TeamMembershipService::class)->resolve(User::findOrFail((int) $argv[2]), (int) $argv[3], true);
    } else {
        throw new RuntimeException('Unknown operation.');
    }
    echo "RESULT:success\n";
} catch (ValidationException $exception) {
    echo "RESULT:rejected\n";
}
