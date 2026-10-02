<?php

namespace App\Observers;

use App\Events\Competition\CompetitionUpdated;
use App\Models\Meta;

class CompetitionMetaObserver
{
    /**
     * Handle the Competition "updated" event.
     *
     * @param  \App\Models\Meta  $meta
     * @return void
     */
    public function updated(Meta $meta)
    {
        if ($meta->metable_type == "Competitions") {
            $competition        = $meta->metable;
            $listOfNotableItems = ["rules", "Prizes"];
            if (in_array($meta->key, $listOfNotableItems)) {
                $changes[$meta->key] = $meta->getChanges()["value"];
                $oldData[$meta->key] = $meta->getOriginal()["value"];

                event(new CompetitionUpdated($competition, $changes, $oldData));
            }
        }
    }
}
