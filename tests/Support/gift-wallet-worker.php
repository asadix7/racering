<?php

require __DIR__.'/../bootstrap.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\User;
use App\Models\Order;
use App\Services\Order\OrderRefundService;
use App\Services\Order\OrderWalletRefund;
use App\Enums\PaymentStatuses;
use App\Services\Payment\GiftWalletLedger;
use Illuminate\Support\Facades\DB;

if (!app()->environment('testing') || config('database.default') !== 'mysql'
    || DB::connection()->getDatabaseName() !== 'atorit_test'
    || config('database.connections.mysql.host') !== 'mysql-test') {
    throw new RuntimeException('Unsafe gift concurrency database.');
}

DB::statement('SET SESSION innodb_lock_wait_timeout = 10');
// Load the same pre-race order snapshot in both independent workers.
$order = in_array($argv[2], ['refund', 'expire'], true)
    ? Order::query()->where('user_id', (int) $argv[1])->findOrFail((int) $argv[3])
    : null;
echo "READY\n";
flush();
if (trim((string) fgets(STDIN)) !== 'GO') {
    exit(2);
}

$user = User::findOrFail((int) $argv[1]);
try {
    if ($order && $argv[2] === 'refund') {
        $released = DB::transaction(fn () => app(OrderRefundService::class)->refund(
            $order, 'G4 concurrent refund', isset($argv[4]) ? (int) $argv[4] : null
        ));
        echo "RESULT:success:".$released."\n";
        exit(0);
    }
    if ($order && $argv[2] === 'expire') {
        // Exercise the same lock/status/refund sequence as ExpirePendingOrders, scoped to this fixture.
        DB::transaction(function () use ($order) {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);
            if (in_array((int) $locked->getRawOriginal('status'), [PaymentStatuses::PENDING->value, PaymentStatuses::FAILED->value], true)) {
                $locked->forceFill(['status' => PaymentStatuses::FAILED->value])->save();
                app(OrderWalletRefund::class)->refund($locked);
            }
        });
        echo "RESULT:success:expired\n";
        exit(0);
    }
    $entry = app(GiftWalletLedger::class)->post($user, (int) $argv[2], $argv[3], $argv[4], $argv[5]);
    echo "RESULT:success:".$entry->id."\n";
} catch (DomainException $exception) {
    echo "RESULT:rejected:".$exception->getMessage()."\n";
}
