<?php

namespace App\Services;

use Exception;
use IPPanel\Errors\Error;

class SMSService
{
    public const SIZE_OF_TOKEN    = 4;
    protected const sender_number = 1000300099;

    protected $pattern;

    protected $lastMessageCost;




    protected \IPPanel\Client  $SMS_instance;

    /**
     * @return mixed
     */
    public function getSMSInstance()
    {
        return $this->SMS_instance;
    }


    public function get_sender_number()
    {
        return self::sender_number;
    }


    /**
     * @param $api_key
     * @return SMSService
     */
    public function setSMSInstance($api_key): SMSService
    {
        $this->SMS_instance = new \IPPanel\Client($api_key);
        return $this;
    }

    public function get_balance()
    {
        return $this->SMS_instance->getCredit();
    }



    public function get_received_message(int $page = 1, int $limit = 10)
    {
        return [$messages, $paginationInfo] = $this->SMS_instance->fetchInbox($page, $limit);
    }


    //
    public function send_code_with_pattern($token, $recivers)
    {
        $patternValues = [
            "code" => $token,
        ];
        try {
            $messageId = $this->SMS_instance->sendPattern(
                "dbadw8r90z6og1x",       // pattern code
                self::sender_number,    // originator
                "$recivers",      // recipient
                $patternValues,  // pattern values
            );
        } catch (Exception $e) {
            dd($e->getMessage());
        }



        return  $messageId;
    }

    public function send_sms_with_pattern($pattern, $patternValues, $receiver)
    {
        try {
            $messageId = $this->SMS_instance->sendPattern(
                "$pattern",       // pattern code
                self::sender_number,    // originator
                "$receiver",      // recipient
                $patternValues,  // pattern values
            );
        } catch (Error $e) {
            throw  new Exception(" در ارسال پیامک با مشکل روبروشدیم ");
        }
        $this->setLastMessageCost($messageId);

        return  $messageId;
    }

    public function send_sms_without_pattern($pattern, $patternValues, $receiver)
    {
        try {
            $messageId = $this->SMS_instance->sendPattern(
                "$pattern",       // pattern code
                self::sender_number,    // originator
                "$receiver",      // recipient
                $patternValues,  // pattern values
            );
        } catch (Error $e) {
            throw  new Exception(" در ارسال پیامک با مشکل روبروشدیم ");
        }
        $this->setLastMessageCost($messageId);

        return  $messageId;
    }

    /**
     * @return mixed
     */
    public function getLastMessageCost()
    {
        return $this->lastMessageCost;
    }

    /**
     * @param  mixed  $lastMessageCost
     */
    public function setLastMessageCost(string $messageId): void
    {
        $message = $this->SMS_instance->getMessage($messageId);

        $cost                  = $message->cost;
        $sitePrice             = ceil($cost / 100) * 100; //ceil  Rial
        $this->lastMessageCost = $sitePrice / 10;

    }
}
