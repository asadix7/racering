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


        $customQueryString = "?did=".$tweet->id;

        //  $title = $username . ' شما را در پست تگ کرده.';
        $title =  "شما در توییت {$tweet->title} تگ شدید";
        $text  = 'در توییت ' . '<a href="' . $toUser->wallUrl($customQueryString) . '">' . $tweet->title . '</a>';
        $type  = 'تگ شدید';

        foreach ($user_tags as $username) {
            $user = User::where('username', $username)->first();


            if (!empty($user)) {
                $user->notify(new UserHashtag($title, $text, $type));
            }
        }
    }
}
