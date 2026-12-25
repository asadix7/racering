<?php

namespace App\Services\Team\Finance;

/** Historical payment source, independent of the current team owner and actor. */
final readonly class PaymentOrigin
{
    private function __construct(public string $kind, public ?int $userId, public ?int $teamId)
    {
        if (($userId !== null && $userId < 1) || ($teamId !== null && $teamId < 1)) {
            throw new \InvalidArgumentException('Payment origin must identify a persisted account.');
        }
    }

    public static function personal(int $userId): self
    {
        return new self('personal', $userId, null);
    }

    public static function team(int $teamId): self
    {
        return new self('team', null, $teamId);
    }

    public function fields(): array
    {
        return ['source_kind' => $this->kind, 'source_user_id' => $this->userId, 'source_team_id' => $this->teamId];
    }
}
