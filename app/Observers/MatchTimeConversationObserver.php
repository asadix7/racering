<?php

namespace App\Observers;

use App\Events\Match\MatchTimeConversationStatusUpdatedToAccept;
use App\Models\MatchTimeConversation;

class MatchTimeConversationObserver
{
    /**
     * Handle the MatchTimeConversation "created" event.
     *
     * @param  \App\Models\MatchTimeConversation  $matchTimeConversation
     * @return void
     */
    public function created(MatchTimeConversation $matchTimeConversation)
    {
        if ($matchTimeConversation->status == 1) {
            // فعال کردن رویداد StatusUpdatedToActive
            event(new MatchTimeConversationStatusUpdatedToAccept($matchTimeConversation));
        }
    }

    /**
     * Handle the MatchTimeConversation "updated" event.
     *
     * @param  \App\Models\MatchTimeConversation  $matchTimeConversation
     * @return void
     */
    public function updated(MatchTimeConversation $matchTimeConversation)
    {
        // بررسی می‌کنیم که آیا وضعیت به 1 تغییر کرده است
        if ($matchTimeConversation->getOriginal('status') != 1 && $matchTimeConversation->status == 1) {
            // فعال کردن رویداد StatusUpdatedToActive
            event(new MatchTimeConversationStatusUpdatedToAccept($matchTimeConversation));
        }
    }

    /**
     * Handle the MatchTimeConversation "deleted" event.
     *
     * @param  \App\Models\MatchTimeConversation  $matchTimeConversation
     * @return void
     */
    public function deleted(MatchTimeConversation $matchTimeConversation)
    {
        //
    }

    /**
     * Handle the MatchTimeConversation "restored" event.
     *
     * @param  \App\Models\MatchTimeConversation  $matchTimeConversation
     * @return void
     */
    public function restored(MatchTimeConversation $matchTimeConversation)
    {
        //
    }

    /**
     * Handle the MatchTimeConversation "force deleted" event.
     *
     * @param  \App\Models\MatchTimeConversation  $matchTimeConversation
     * @return void
     */
    public function forceDeleted(MatchTimeConversation $matchTimeConversation)
    {
        //
    }
}
