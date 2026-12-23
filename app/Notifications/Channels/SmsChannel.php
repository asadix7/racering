<?php

namespace App\Notifications\Channels;

use App\Models\Options;
use App\Services\SMSService;
use App\Traits\NotifiableSmsTrait;
use Exception;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;


class SmsChannel
{
    protected SMSService $smsService;
    protected SMSService $smsPort;
    use NotifiableSmsTrait;

    public function __construct(SMSService $smsService ,protected Options $options,)
    {
        $this->smsService = $smsService;
    }


    public function settPort()
    {
        $this->smsPort = $this->smsService->setSMSInstance(config('app.IPPanel_sms_key'));
    }



    public function send($notifiable, Notification $notification)
    {
        $messageData = [];

        try {

            $cost =  $this->options->getSMSCommission();

            $messageData = $notification->toSms($notifiable);
            if (empty($messageData)) {
                return false;
            }

            $this->settPort();

            if ($this->smsPort->get_balance() <= 0) {
                throw  new Exception("زمان ثبت شد اما در ارسال پیامک با مشکل روبروشدیم به مدیریت تیکت ارسال کنید");
            }

            $messageID = $this->smsPort->send_sms_with_pattern(
                $messageData["pattern"],
                $messageData["patternValues"],
                $messageData["receiverNumber"]
            );

            $this->smsPort->setLastMessageCost($messageID);

            $this->setLog($messageID,$messageData);

            //$Cost = $this->smsPort->getLastMessageCost();


            $notification->AfterSendMessageProcess($cost);


        }catch (Exception $e){
            Log::build([
                'driver' => 'single',
                'path' => storage_path('logs/SMS/ErrorSmsChannel.log'), // مسیر فایل لاگ
            ])->error('Error: ' . $e->getMessage(),[
                    'message' => $e->getMessage(),
                    'file' => $e->getFile(),
                    'data' => $messageData,
                    'line' => $e->getLine(),
                ]
            );

            // SMS is a best-effort channel. The notification has already
            // been delivered through its primary channel (usually database),
            // so an outage or invalid recipient must not discard it or break
            // the user's request.
            return false;
        }



    }

    private function setLog(int $messageID, $messageData)
    {
        Log::build([
            'driver' => 'single',
            'path' => storage_path('logs/SMS/SmsChannel.log'), // مسیر فایل لاگ
        ])->error('MessageID : '.$messageID ,$messageData  );
    }
}
