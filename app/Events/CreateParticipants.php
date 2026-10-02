<?php

namespace App\Events;

use App\Models\Participant;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class CreateParticipants
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;


    public $participant;
    public $source;
    /**
     * Create a new event instance.
     *
     * @return void
     */
    public function __construct(Participant $participant, $source = null)
    {
        $this->participant = $participant;
        $this->source = $source;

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
