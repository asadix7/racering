<?php

require __DIR__.'/../bootstrap.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\User;
use App\Services\Payment\GiftWalletLedger;
use Illuminate\Support\Facades\DB;

if (!app()->environment('testing') || config('database.default') !== 'mysql'
    || DB::connection()->getDatabaseName() !== 'atorit_test'
    || config('database.connections.mysql.host') !== 'mysql-test') {
    throw new RuntimeException('Unsafe gift concurrency database.');
}

DB::statement('SET SESSION innodb_lock_wait_timeout = 10');
echo "READY\n";
flush();
if (trim((string) fgets(STDIN)) !== 'GO') {
    exit(2);
}

$user = User::findOrFail((int) $argv[1]);
try {
    $entry = app(GiftWalletLedger::class)->post($user, (int) $argv[2], $argv[3], $argv[4], $argv[5]);
    echo "RESULT:success:".$entry->id."\n";
} catch (DomainException $exception) {
    echo "RESULT:rejected:".$exception->getMessage()."\n";
}
