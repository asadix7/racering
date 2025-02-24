<?php

namespace App\Listeners\Match;

use App\Events\Match\MatchTimeConversationStatusUpdatedToAccept;
use App\Models\Traits\MatchModelTrait;

class UpdateFinalTimeForMatch
{
    /**
     * Create the event listener.
     *
     * @return void
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     *
     * @param  \App\Events\Competition\CompetitionSaved  $event
     * @return void
     */
    public function handle(MatchTimeConversationStatusUpdatedToAccept $event)
    {
        /** @var MatchModelTrait $matchable */

        $matchable  = $event->matchTimeConversation->matchable;
        $startTTime = $event->matchTimeConversation->start_at;
        $matchable->update(["start_at" => $startTTime,
                            "status"   => 7,
        ]);
    }
}
