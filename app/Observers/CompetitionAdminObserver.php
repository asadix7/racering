<?php

namespace App\Observers;

use App\Models\CompetitionAdmin;
use App\Notifications\competition\CompetitionAdminInvitedNotification;

class CompetitionAdminObserver
{
    public function created(CompetitionAdmin $admin)
    {
        $this->notifyIfPending($admin);
    }

    /** a rejected/cancelled invite sent again */
    public function updated(CompetitionAdmin $admin)
    {
        if ($admin->wasChanged('status')) {
            $this->notifyIfPending($admin);
        }
    }

    private function notifyIfPending(CompetitionAdmin $admin): void
    {
        if ($admin->isPending()) {
            $admin->user?->notify(new CompetitionAdminInvitedNotification($admin));
        }
    }
}
