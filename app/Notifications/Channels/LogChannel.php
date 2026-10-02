<?php

namespace App\Notifications\Channels;

use App\Models\Competition\Competition_logs;
use Illuminate\Notifications\Notification;

class LogChannel
{
    public function __construct()
    {
    }


    public function send($notifiable, Notification $notification)
    {
        $messageData = $notification->toLog($notifiable);
        if (empty($messageData)) {
            return false;
        }

        $this->invokeStoreLog($messageData);
    }


    public function invokeStoreLog($messageData)
    {
        Competition_logs::create($messageData);
    }
}
