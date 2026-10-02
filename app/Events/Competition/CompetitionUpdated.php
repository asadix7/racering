<?php

namespace App\Events\Competition;

use App\Models\Competition\Competition;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class CompetitionUpdated
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    public Competition $competition;
    public array $changes;
    public array $oldData;


    /**
     * Create a new event instance.
     *
     * @param Competition $competition
     * @param array $changes
     */
    public function __construct(Competition $competition, array $changes, array $oldData = [])
    {
        $this->competition = $competition;
        $this->changes     = $changes;
        $this->oldData     = $oldData;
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
