<?php

namespace App\Jobs;

use App\Services\Team\TeamFollowerEvents;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

final class DeliverTeamFollowerEvent implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 3;
    public array $backoff = [30, 120, 300];

    public function __construct(public string $kind, public string $source, public ?int $actorId, public string $occurredAt)
    {
    }

    public function handle(TeamFollowerEvents $events): void
    {
        $events->deliver($this->kind, $this->source, $this->actorId, $this->occurredAt);
    }
}
