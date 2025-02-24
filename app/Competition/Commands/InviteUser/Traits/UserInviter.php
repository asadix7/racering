<?php

namespace App\Competition\Commands\InviteUser\Traits;

use App\Enums\UserRestrictionType;
use App\Models\Competition\Competition;

trait UserInviter
{
    public function inviteUser($user, Competition $competition, $inviter)
    {
        if ($competition->hasPlayer($user)) {
            return [
                'ok'  => false,
                'msg' => 'شرکت کننده در حال حاضر در مسابقه حضور دارد',
            ];
        }

        $fullBlockRestrictions = $user->userRestrictions->where("restriction_type", UserRestrictionType::COMPETITION_BLOCK->value)->isNotEmpty();
        if ($fullBlockRestrictions) {
            return [
                'ok'  => false,
                'msg' => 'حساب این بازیکن  برای شرکت در مسابقات مسدود شده است ، لطفا با پشتیبانی در تماس باشید .',
            ];
        }

        if ($competition->hasPlayer($user)) {
            return [
                'ok'  => false,
                'msg' => 'شرکت کننده در حال حاضر در مسابقه حضور دارد',
            ];
        }



        $invited        = (bool) $competition->inviteAction($user, $inviter);
        $results['ok']  = $invited;
        $results['msg'] = $invited ? 'دعوتنامه با موفقیت ارسال شد' : 'دعوتنامه ای قبلا برای کاربر ارسال شده است';
        return $results;
    }
}
