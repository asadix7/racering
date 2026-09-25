<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MessageSeen implements ShouldBroadcast
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    public $messageId;
    public $chatId;
    protected $senderId;

    public function __construct($senderId, $messageId, $chatId)
    {
        $this->senderId  = $senderId;
        $this->messageId = $messageId;
        $this->chatId    = $chatId;
    }

    public function broadcastOn()
    {
        return new PrivateChannel('iChat.' . $this->senderId);
    }

    public function broadcastAs()
    {
        return 'messageSeen';
    }
}
