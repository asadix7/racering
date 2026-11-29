<?php

namespace App\Observers;

use App\Enums\UserRestrictionType;
use App\Models\Comment;
use App\Notifications\Admin\Notice;
use Exception;
use Illuminate\Support\Facades\Notification;

class CommentObserver
{

    public function creating(Comment $comment)
    {
        $currentUser = auth()->user();

        // بررسی محدودیت‌های کاربر
        $fullBlockRestrictions = $currentUser->userRestrictions->where("restriction_type", UserRestrictionType::COMMENT_BLOCK->value)->isNotEmpty();

        if ($fullBlockRestrictions && !$currentUser->isSuperAdmin()) {
            // اگر کاربر مسدود است، خطا برگردانید
            throw new Exception('حساب شما برای ثبت نظر مسدود شده است ، لطفا با پشتیبانی در تماس باشید .');
        }

    }


    /**
     * Handle the Comment "created" event.
     *
     * @param \App\Models\Comment $comment
     * @return void
     */
    public function created(Comment $comment)
    {

        if (!(bool)$comment->publish) {

            $link = $comment->adminLink();
            $title   = "نظر جدید ثبت شد ";
            $content = "<a href='{$link}' target='_blank' > {$comment->title()}</a>";

            Notification::send(getAdmins(), new Notice($title, $content,  $comment));
        }
    }

    /**
     * Handle the Comment "updated" event.
     *
     * @param \App\Models\Comment $comment
     * @return void
     */
    public function updated(Comment $comment)
    {
        //
    }

    /**
     * Handle the Comment "deleted" event.
     *
     * @param \App\Models\Comment $comment
     * @return void
     */
    public function deleted(Comment $comment)
    {
        //
    }

    /**
     * Handle the Comment "restored" event.
     *
     * @param \App\Models\Comment $comment
     * @return void
     */
    public function restored(Comment $comment)
    {
        //
    }

    /**
     * Handle the Comment "force deleted" event.
     *
     * @param \App\Models\Comment $comment
     * @return void
     */
    public function forceDeleted(Comment $comment)
    {
        //
    }
}
