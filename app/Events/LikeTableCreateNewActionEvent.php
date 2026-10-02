<?php

namespace App\Events;

use App\Models\Like;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class LikeTableCreateNewActionEvent
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    public $action;
    /**
     * @var mixed
     */
    public $likeable_type;
    /**
     * @var mixed
     */
    public $user_id;

    /**
     * Create a new event instance.
     *
     * @return void
     */
    public function __construct(Like $like)
    {
        $this->action        = $like->action;
        $this->user_id       = $like->user_id;
        $this->likeable_id   = $like->likeable_id;
        $this->likeable_type = $like->likeable_type;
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
