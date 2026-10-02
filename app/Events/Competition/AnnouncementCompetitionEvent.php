<?php

namespace App\Events\Competition;

use App\Models\Announcement;
use App\Models\Competition\Competition;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class AnnouncementCompetitionEvent
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    public Competition $competition;
    public Announcement $announcement;


    /**
     * Create a new event instance.
     *
     * @param Competition $competition
     * @param Announcement $announcement
     */
    public function __construct(Competition $competition, Announcement $announcement)
    {
        $this->competition  = $competition;
        $this->announcement = $announcement;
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
