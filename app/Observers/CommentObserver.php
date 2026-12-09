<?php

namespace App\Observers;

use App\Enums\UserRestrictionType;
use App\Models\Comment;
use App\Notifications\Admin\Notice;
use App\Notifications\BlogCommentInteraction;
use Exception;
use Illuminate\Support\Facades\Notification;

class CommentObserver
{

    public function creating(Comment $comment)
    {
        $currentUser = auth()->user();

        // بررسی محدودیت‌های کاربر
        $fullBlockRestrictions = $currentUser->hasActiveRestriction(UserRestrictionType::COMMENT_BLOCK);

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
        } else {
            $this->notifyReply($comment);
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
        // A reply held for moderation is announced once an admin publishes it
        if ($comment->wasChanged('publish') && (bool)$comment->publish) {
            $this->notifyReply($comment);
        }
    }

    private function notifyReply(Comment $comment): void
    {
        $parent = $comment->parent_id ? Comment::find($comment->parent_id) : null;

        if ($parent && $comment->user) {
            BlogCommentInteraction::send(BlogCommentInteraction::REPLY, $comment->user, $parent, $comment);
        }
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
