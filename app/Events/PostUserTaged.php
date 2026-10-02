<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use App\Models\BlogPost;

class PostUserTaged
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    public $blog;
    /**
     * Create a new event instance.
     *
     * @return void
     */
    public function __construct(BlogPost $blog)
    {
        $this->blog = $blog;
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
