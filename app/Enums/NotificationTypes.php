<?php

namespace App\Enums;

use App\Models\Competition\Competition;

class NotificationTypes
{
    public const COMPETITION  = "اطلاعیه مسابقات";
    public const TICKET = "اطلاعیه تیکت";
    public const MATCHRESUALT = "نیتجه بازی";

    public const CHANGE_USER_SETTING_TITLE = "تغییرات در تنظیمات حساب کاربری";
    public const AWARDS                    = "جوایز مسابقات ";
    public const LOSE_THE_MATCH            = "حذف از مسابقه";
    public const CHANGE_TICKET_STATUS      = "تغییر وضعیت تیکیت ";
    public const FAQ_ANSWER                = "پاسخ به سوال FAQ ";
    public const WITHDRAW_WALLET           = "درخواست تسویه";

    public static function generateText(Competition $competition, $key)
    {
        switch ($key) {
            case "start_at":
                $text = CompetitionLogStatus::generateStartTimeChangeText($competition);
                break;
            case "" . CompetitionLogStatus::ENDING_KEY_ACTION . "":
                $text = CompetitionLogStatus::generateEndingText($competition);
                break;
            case "" . CompetitionLogStatus::CANCELING_KEY_ACTION . "":
                $text = CompetitionLogStatus::generateCancelingText($competition);
                break;
            case "" . self::CHANGE_USER_SETTING_TITLE . "":
                $text = CompetitionLogStatus::generateCancelingText($competition);
                break;
            case "StartGame":
                $text = CompetitionLogStatus::generateStartingText($competition);
                break;
            case "Prizes":
            case "slug":
            case "content":
            case "rules":
                $text = CompetitionLogStatus::generateOtherChangesText($competition, $key);
                break;
            default:
                $text = CompetitionLogStatus::generateOtherChangesText($competition, $key);
                break;
        }
        return $text;
    }
}
