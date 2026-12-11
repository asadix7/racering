<?php

namespace Tests\Characterization\Concerns;

use App\Services\SMSService;

/** Records SMS instead of calling IPPanel. Bind with app()->instance(SMSService::class, new FakeSms()). */
class FakeSms extends SMSService
{
    /** @var array<int,array{pattern:string,receiver:string,values:array}> */
    public array $sent = [];

    public function setSMSInstance($api_key): SMSService
    {
        return $this;
    }

    public function get_balance()
    {
        return 1000000;
    }

    public function send_code_with_pattern($token, $recivers)
    {
        $this->sent[] = ['pattern' => 'otp', 'receiver' => (string) $recivers, 'values' => []];

        return count($this->sent);
    }

    public function send_sms_with_pattern($pattern, $patternValues, $receiver)
    {
        $this->sent[] = ['pattern' => (string) $pattern, 'receiver' => (string) $receiver, 'values' => (array) $patternValues];

        return count($this->sent);
    }

    public function setLastMessageCost(string $messageId): void
    {
        $this->lastMessageCost = 100;
    }
}
