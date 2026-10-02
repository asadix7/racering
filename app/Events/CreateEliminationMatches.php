<?php

namespace App\Events;

use App\Models\Competition\Competition;
use App\Models\Participant;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class CreateEliminationMatches
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;


    public $participants;
    public Competition $competition;
    /**
     * Create a new event instance.
     *
     * @return void
     */
    public function __construct(array $participants,Competition $competition)
    {
        $this->participants = $participants;
        $this->competition = $competition;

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
