<?php

namespace App\Observers;

use App\Models\Financial;
use App\Models\WalletTransaction;

class WalletTransactionObserver
{
    /**
     * Handle the WalletTransaction "created" event.
     *
     * @param  \App\Models\WalletTransaction  $walletTransaction
     * @return void
     */
    public function created(WalletTransaction $transaction)
    {
        // ذخیره اطلاعات تراکنش در جدول financials
        Financial::create([
            'user_id' => $transaction->user_id,
            'financialable_type' => morphName($transaction),
            'financialable_id' => $transaction->id,
        ]);
    }

    /**
     * Handle the WalletTransaction "updated" event.
     *
     * @param  \App\Models\WalletTransaction  $walletTransaction
     * @return void
     */
    public function updated(WalletTransaction $walletTransaction)
    {
        //
    }

    /**
     * Handle the WalletTransaction "deleted" event.
     *
     * @param  \App\Models\WalletTransaction  $walletTransaction
     * @return void
     */
    public function deleted(WalletTransaction $walletTransaction)
    {
        //
    }

    /**
     * Handle the WalletTransaction "restored" event.
     *
     * @param  \App\Models\WalletTransaction  $walletTransaction
     * @return void
     */
    public function restored(WalletTransaction $walletTransaction)
    {
        //
    }

    /**
     * Handle the WalletTransaction "force deleted" event.
     *
     * @param  \App\Models\WalletTransaction  $walletTransaction
     * @return void
     */
    public function forceDeleted(WalletTransaction $walletTransaction)
    {
        //
    }
}
