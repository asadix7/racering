<?php

namespace App\Services\Team;

use App\Services\SMSService;
use RuntimeException;

class TeamOwnershipSms
{
    public function __construct(private SMSService $sms)
    {
    }

    public function send(string $phone, string $code, string $side): void
    {
        $pattern = config('teams.ownership_'.$side.'_sms_pattern');
        $key = config('app.IPPanel_sms_key');
        if (!is_string($pattern) || $pattern === '' || !is_string($key) || $key === '') {
            throw new RuntimeException('Ownership SMS is not configured.');
        }
        $client = $this->sms->setSMSInstance($key)->getSMSInstance();
        if (!$client->sendPattern($pattern, (string) $this->sms->get_sender_number(), $phone, ['code' => $code])) {
            throw new RuntimeException('Ownership SMS failed.');
        }
    }
}
