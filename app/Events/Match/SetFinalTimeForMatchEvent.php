<?php

namespace App\Events\Match;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class SetFinalTimeForMatchEvent
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    /**
     * Create a new event instance.
     *
     * @return void
     */
    public $match;
    public $originalStartAt;
    public $newStartAt;

    public function __construct($match, $originalStartAt, $newStartAt)
    {
        $this->match           = $match;
        $this->originalStartAt = $originalStartAt;
        $this->newStartAt      = $newStartAt;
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
