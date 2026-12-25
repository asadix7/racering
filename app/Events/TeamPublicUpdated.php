<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/** Only public profile invalidation; never emit from private membership workflows. */
class TeamPublicUpdated implements ShouldBroadcast, ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(private string $publicId)
    {
    }

    public function broadcastOn(): array
    {
        return [new Channel('teams.public.'.$this->publicId)];
    }

    public function broadcastAs(): string
    {
        return 'teams.public.updated';
    }

    public function broadcastWith(): array
    {
        return ['refresh' => true];
    }
}
