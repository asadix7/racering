<?php

namespace App\Observers;

use App\Enums\UserRestrictionType;
use App\Events\Match\SetFinalTimeForMatchEvent;
use App\Events\User\ChangeSettings;
use App\Events\User\UserTweetTaged;
use App\Models\Comment;
use App\Models\Tweet;
use App\Models\User;
use App\Notifications\Admin\Notice;
use Exception;
use Illuminate\Support\Facades\Notification;

class TweetObserver
{

    public function creating(Tweet $tweet)
    {
        /** @var User $currentUser */

        $toID =$tweet->to_id ;
        $currentUser = auth()->user();

        if($toID==$currentUser->id ){

            $fullBlockRestrictions = $currentUser->userRestrictions->where("restriction_type", UserRestrictionType::POST_ON_WALL_BLOCK->value)->isNotEmpty();

            if ($fullBlockRestrictions && !$currentUser->isSuperAdmin()) {
                // اگر کاربر مسدود است، خطا برگردانید
                throw new Exception('حساب شما برای ثبت بر روی دیوار مسدود شده است ، لطفا با پشتیبانی در تماس باشید .');
            }
        }
        else{
            $fullBlockRestrictions = $currentUser->userRestrictions->where("restriction_type", UserRestrictionType::POST_ON_ANY_WALL_BLOCK->value)->isNotEmpty();

            if ($fullBlockRestrictions && !$currentUser->isSuperAdmin()) {
                // اگر کاربر مسدود است، خطا برگردانید
                throw new Exception('حساب شما برای ثبت بر روی دیوار دیگران مسدود شده است ، لطفا با پشتیبانی در تماس باشید .');
            }
        }


        if($tweet->publish == 1){

            $this->callUserTweetTagedEvent($tweet);

        }

    }


    public function updated(Tweet $tweet)
    {
        $changes  = $tweet->getChanges();
        $original = $tweet->getOriginal();

        try {

            if ($tweet->isDirty('publish') && $changes["publish"] == 1) {

                $this->callUserTweetTagedEvent($tweet);
            }


        }catch (Exception $e){
            /*
            dd($e->getMessage(), $changes["publish"] ,
                $tweet->getChanges(),$tweet->getOriginal(),$tweet->isDirty('publish'));*/
        }



    }

    private function callUserTweetTagedEvent(Tweet $tweet)
    {

        event(new UserTweetTaged($tweet));

    }


}
