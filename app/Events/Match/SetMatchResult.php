<?php

namespace App\Events\Match;

use App\Models\Competition\Competition;
use App\Models\Traits\MatchModelTrait;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class SetMatchResult
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    public Competition $competition;
    public $match;


    /**
     * Create a new event instance.
     *
     * @param Competition $competition
     * @param MatchModelTrait $user
     */
    public function __construct(Competition $competition, $match)
    {
        $this->competition = $competition;
        $this->match       = $match;
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return \Illuminate\Broadcasting\Channel|array
     */
    public function broadcastOn()
    {
        return new PrivateChannel('channel-name');
    }
}
