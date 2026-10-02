<?php

namespace App\Events\Competition;

use App\Models\Competition\Competition;
use App\Models\Invite;
use App\Models\User;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class InvitedToCompetitionEvent
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    public Competition $competition;
    public User $user;
    public Invite $inviteObject;


    /**
     * Create a new event instance.
     *
     * @param Invite $invite
     */
    public function __construct(Invite $invite)
    {
        $this->competition  = $invite->competition()->first();
        $this->user         = $invite->invited()->first();
        $this->inviteObject = $invite;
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
