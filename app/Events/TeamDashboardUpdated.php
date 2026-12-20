<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/** Invalidation only. The authenticated HTTP read remains authoritative. */
class TeamDashboardUpdated implements ShouldBroadcast, ShouldDispatchAfterCommit
{
    use Dispatchable;

    /** @param list<int> $userIds */
    public function __construct(private array $userIds)
    {
    }

    public function broadcastOn(): array
    {
        return array_map(fn (int $id) => new PrivateChannel('App.Models.User.'.$id), $this->userIds);
    }

    public function broadcastAs(): string
    {
        return 'teams.updated';
    }

    public function broadcastWith(): array
    {
        return ['refresh' => true];
    }
}
