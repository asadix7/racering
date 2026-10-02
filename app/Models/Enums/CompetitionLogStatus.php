<?php

namespace App\Models\Enums;

use App\Models\Competition\Competition;

class CompetitionLogStatus
{
    public const Start               = 0;
    public const shuffell            = 1;
    public const SetResult           = 2;
    public const Invite              = 3;
    public const CANCELED            = 4;
    public const isEnd               = 5;
    public const ChangeData          = 6;
    public const WithdrawCompetition = 7;
    public const Restrict            = 8;
    public const Aannouncement       = 9;
    public const Register            = 10;
    public const CapacityPercentage  = 11;
    public const SetMedal            = 12;

    public const SetTimeForMatch = 13;

    public const CANCELING_KEY_ACTION = "canceled";
    public const ENDING_KEY_ACTION    = "ending";


    public static function getStatusName(int $status): string
    {
        switch ($status) {
            case self::Start:
                return 'شروع مسابقه';
            case self::shuffell:
                return 'شافل';
            case self::SetResult:
                return 'ثبت نتیجه ';
            case self::Invite:
                return 'دعوت از شرکت کننده ';
            case self::CANCELED:
                return 'لغو شده';
            case self::ChangeData:
                return 'تغییرات در مشخصات مسابقه ';
            case self::isEnd:
                return 'پایان مسابقه';
            case self::WithdrawCompetition:
                return 'انصراف از مسابقه';
            case self::Restrict:
                return 'محروم شدن کاربر';
            case self::Aannouncement:
                return 'اطلاعیه جدید';
            case self::Register:
                return 'ثبت نام جدید';
            case self::CapacityPercentage:
                return 'ظرفیت مسابقه';
            case self::SetMedal:
                return 'برندگان';
            case self::SetTimeForMatch:
                return 'زمان برگزاری مسابقه';
            default:
                return 'وضعیت نامعتبر';
        }
    }


    public static function generateStartTimeChangeText($competition)
    {
        $competitionLink = $competition->displayNameWithLink();
        $newTime         = Pdate($competition->start_at);
        if (is_null($competition->getOriginal("start_at"))) {
            $text = "زمان شروع مسابقه {$competitionLink}   {$newTime} تعیین شد.";
        } else {
            $oldTime = Pdate($competition->getOriginal("start_at"));
            $text    = "زمان شروع مسابقه {$competitionLink} از $oldTime به $newTime تغییر کرد.";
        }

        return $text;
    }
    public static function generatePrizesChangeText(Competition $competition, $changes, $oldData)
    {
        $old           = json_decode($oldData["Prizes"], true);
        $totalOldPrize = array_sum(array_column($old, "amount"));
        $new           = json_decode($changes["Prizes"], true);
        $totalNewPrize = array_sum(array_column($new, "amount"));
        return "جایزه از  $totalOldPrize به $totalNewPrize تغییر کرد";
    }

    public static function generateOtherChangesText(Competition $competition, $key)
    {
        $competitionLink = $competition->displayNameWithLink();
        $name            = self::getChangeKeyName($key);
        return $name . "در مسابقه {$competitionLink} تغییر کرده است";
    }
    public static function getChangeKeyName($key)
    {
        $fieldMapping = [
            // 'start_at' => 'زمان شروع ',
            'Prizes'  => 'جوایز ',
            'slug'    => 'لینک  ',
            'content' => ' توضیحات ',
            'rules'   => 'قوانین ',
        ];
        return $fieldMapping[$key] ?? false;
    }

    public static function generateEndingText(Competition $competition)
    {
        $competitionLink = $competition->displayNameWithLink();
        $end_at          = Pdate($competition->end_at);

        return " مسابقه $competitionLink در  $end_at  پایان یافت ";
    }
    public static function generateStartingText(Competition $competition)
    {
        $competitionLink = $competition->displayNameWithLink();
        $start_at        = Pdate($competition->start_at);

        return "شروع مسابقه $competitionLink در " . $start_at;
    }

    public static function generateCancelingText(Competition $competition)
    {
        $competitionLink = $competition->displayNameWithLink();
        $end_at          = Pdate($competition->end_at);

        return "لغو  مسابقه $competitionLink در " . $end_at;
    }
}
