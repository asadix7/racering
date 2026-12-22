<?php

namespace App\Services\Team;

use App\Services\SMSService;
use RuntimeException;

class TeamTransferSms
{
    public function __construct(private SMSService $sms)
    {
    }

    public function send(string $phone, string $code): void
    {
        $pattern = config('teams.transfer_sms_pattern');
        $key = config('app.IPPanel_sms_key');
        if (!is_string($pattern) || $pattern === '' || !is_string($key) || $key === '') {
            throw new RuntimeException('Transfer SMS is not configured.');
        }

        // Reuse the provider, not the legacy session-based login OTP or its dd() path.
        $client = $this->sms->setSMSInstance($key)->getSMSInstance();
        $messageId = $client->sendPattern($pattern, (string) $this->sms->get_sender_number(), $phone, ['code' => $code]);
        if (!$messageId) {
            throw new RuntimeException('Transfer SMS failed.');
        }
    }
}
