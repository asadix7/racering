<?php

namespace App\Observers;

use App\Events\Competition\CompetitionUpdated;
use App\Models\Competition\Competition;

class CompetitionObserver
{
    // توییت «مسابقه جدید» دیگر هنگام ایجاد ارسال نمی‌شود؛ پس از تایید مدیریت در CompetitionApprovalService::announce ارسال می‌شود

    /**
     * Handle the Competition "updated" event.
     *
     * @param  \App\Models\Competition\Competition  $competition
     * @return void
     */
    public function updated(Competition $competition)
    {
        event(new CompetitionUpdated($competition, $competition->getChanges()));
    }




    /**
     * Handle the Competition "deleted" event.
     *
     * @param  \App\Models\Competition\Competition  $competition
     * @return void
     */
    public function deleted(Competition $competition)
    {
        //
    }

    /**
     * Handle the Competition "restored" event.
     *
     * @param  \App\Models\Competition\Competition  $competition
     * @return void
     */
    public function restored(Competition $competition)
    {
        //
    }

    /**
     * Handle the Competition "force deleted" event.
     *
     * @param  \App\Models\Competition\Competition  $competition
     * @return void
     */
    public function forceDeleted(Competition $competition)
    {
        //
    }
}
