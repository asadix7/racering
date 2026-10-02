<?php

namespace App\Listeners;

use App\Events\PostUserTaged;
use App\Models\User;
use App\Notifications\UserHashtag;

class PostSendNotif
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
     * @param  \App\Events\PostUserTaged  $event
     * @return void
     */
    public function handle(PostUserTaged $event)
    {
        $blog  = $event->blog;
        $username = auth()->user()->username;

        if(empty($blog))
            return false;


      //  $title = $username . ' شما را در پست تگ کرده.';
        $title =  "شما در مقاله {$blog->title} تگ شدید";
        $text  = 'در پست ' . '<a href="/blog/' . $blog->slug . '">' . $blog->title . '</a>';
        $type  = 'تگ شدید';

        foreach ($blog->user_tags as $username) {
            $user = User::where('username', $username)->first();
            if (!empty($user)) {
                $user->notify(new UserHashtag($title, $text, $type));
            }
        }
    }
}
