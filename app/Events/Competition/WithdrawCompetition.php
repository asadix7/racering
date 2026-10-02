<?php

namespace App\Events\Competition;

use App\Models\Competition\Competition;
use App\Models\User;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class WithdrawCompetition
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    public Competition $competition;
    public User $user;


    /**
     * Create a new event instance.
     *
     * @param Competition $competition
     * @param User $user
     */
    public function __construct(Competition $competition, User $user)
    {
        $this->competition = $competition;
        $this->user        = $user;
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
