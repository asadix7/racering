<?php

namespace App\Listeners;

use App\Events\PostUserTaged;
use App\Events\User\UserTweetTaged;
use App\Models\User;
use App\Notifications\UserHashtag;

class TweetTagedSendNotif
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
     * @param   UserTweetTaged $event
     * @return void
     */
    public function handle(UserTweetTaged $event)
    {
        $tweet  = $event->tweet;
        $username = auth()->user()->username;

        if(empty($tweet) )
            return false;

        /** @var User $toUser */

        $toUser =  $tweet->to_user ;
        $user_tags =  $tweet->content['userTags'] ?? [] ;
        if(empty($user_tags) )
            return false;


        //  $title = $username . ' شما را در پست تگ کرده.';
        $postTitle = trim((string) $tweet->title);
        $title =  $postTitle !== '' ? "شما در پست {$postTitle} تگ شدید" : "شما در یک پست تگ شدید";
        $url   = $toUser->url();
        $text  = 'در ' . '<a href="' . $url . '">' . ($postTitle !== '' ? "پست {$postTitle}" : 'این پست') . '</a>';
        $type  = 'تگ شدید';

        foreach ($user_tags as $username) {
            $user = User::where('username', $username)->first();


            if (!empty($user)) {
                $user->notify(new UserHashtag($title, $text, $type, $url));
            }
        }
    }
}
