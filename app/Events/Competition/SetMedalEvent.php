<?php

namespace App\Events\Competition;

use App\Models\Competition\Competition;
use App\Models\Medal;
use App\Models\Participant;
use App\Models\User;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class SetMedalEvent
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    public Competition $competition;
    public User $user;
    public Medal $medal;
    public $placement;
    public Participant $participant;


    /**
     * @param Medal $medal
     */
    public function __construct(Medal $medal)
    {
        $this->medal = $medal;
        //$medal->participant->displayName();
        $this->user        = $medal->participant->user;
        $this->placement   = $medal->participant->placement;
        $this->participant = $medal->participant;
        $this->competition = $medal->competition;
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
