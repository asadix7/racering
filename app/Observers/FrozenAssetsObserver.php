<?php

namespace App\Observers;

use App\Models\Financial;
use App\Models\FrozenAssets;

class FrozenAssetsObserver
{
    /**
     * Handle the FrozenAssets "created" event.
     *
     * @param  \App\Models\FrozenAssets  $frozenAssets
     * @return void
     */
    public function created(FrozenAssets $frozenAssets)
    {
        Financial::create([
            'user_id'            => $frozenAssets->user_id,
            'financialable_type' => morphName($frozenAssets),
            'financialable_id'   => $frozenAssets->id,
        ]);
    }

    /**
     * Handle the FrozenAssets "updated" event.
     *
     * @param  \App\Models\FrozenAssets  $frozenAssets
     * @return void
     */
    public function updated(FrozenAssets $frozenAssets)
    {
        //
    }

    /**
     * Handle the FrozenAssets "deleted" event.
     *
     * @param  \App\Models\FrozenAssets  $frozenAssets
     * @return void
     */
    public function deleted(FrozenAssets $frozenAssets)
    {
        //
    }

    /**
     * Handle the FrozenAssets "restored" event.
     *
     * @param  \App\Models\FrozenAssets  $frozenAssets
     * @return void
     */
    public function restored(FrozenAssets $frozenAssets)
    {
        //
    }

    /**
     * Handle the FrozenAssets "force deleted" event.
     *
     * @param  \App\Models\FrozenAssets  $frozenAssets
     * @return void
     */
    public function forceDeleted(FrozenAssets $frozenAssets)
    {
        //
    }
}
