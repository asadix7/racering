<?php

namespace App\Listeners;

use App\Events\UserTaged;
use App\Models\User;
use App\Notifications\UserHashtag;

class SendNotif
{
    /**
     * Create the event listener.
     *
     * @return void
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     *
     * @param  \App\Events\UserTaged  $event
     * @return void
     */
    public function handle(UserTaged $event)
    {
        $comment = $event->comment;
        $title   = $comment->User->username . ' شما را در کامنت تگ کرده.';
        $type    = 'تگ شده';
        if ($comment->commentable_type == 'Competitions') {
            $text = 'در کامنت های مسابقه ' . '<a href="/t/' . $comment->commentable->slug . '">' . $comment->commentable->title . '</a>';
        } elseif ($comment->commentable_type == 'BlogPost') {
            $text = 'در کامنت های پست ' . '<a href="/blog/' . $comment->commentable->slug . '">' . $comment->commentable->title . '</a>';
        }

        foreach ($comment->user_tags as $username) {
            $user = User::where('username', $username)->first();
            if (!empty($user)) {
                $user->notify(new UserHashtag($title, $text, $type));
            }
        }
    }
}
