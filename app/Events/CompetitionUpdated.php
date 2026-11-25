<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Lightweight "something changed" signal for the public tournament page.
 * Carries only the competition id and section names; clients refetch the page.
 */
class CompetitionUpdated implements ShouldBroadcastNow
{
    use Dispatchable;
    use InteractsWithSockets;

    public $competitionId;
    public $sections;

    public function __construct($competitionId, array $sections)
    {
        $this->competitionId = (int) $competitionId;
        $this->sections      = array_values($sections);
    }

    public function broadcastOn()
    {
        return new Channel('competition.' . $this->competitionId);
    }

    public function broadcastAs()
    {
        return 'competition.updated';
    }

    public function broadcastWith()
    {
        return ['sections' => $this->sections];
    }
}
