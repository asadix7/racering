<?php

namespace App\Listeners;

use App\Events\LikeTableCreateNewActionEvent;
use App\Models\Tweet;
use App\Models\User;
use App\Notifications\User\FollowNotifications;
use App\Notifications\User\LikeDislikeNotifications;

class LikeTableListener
{
    private LikeTableCreateNewActionEvent $event;
    private $follower;
    private $following;

    /**
     * Create the event listener.
     *
     * @return void
     */
    public function __construct()
    {
    }

    /**
     * Handle the event.
     *
     * @param  LikeTableCreateNewActionEvent  $event
     * @return void
     */
    public function handle($event)
    {
        $this->event = $event;
        $this->manageActions($event->action);
    }

    private function manageActions($action)
    {
        switch ($action) {
            case "follow":
                $this->handelFollowAction();
                break;
            case "like":
            case "dislike":
                $this->handelLikeAction($action);
                break;
        }
    }

    private function handelFollowAction()
    {
        $this->setUserCallAction($this->event->user_id);
        $this->setUserFollowing($this->event->likeable_id);
        $this->following->notify(new FollowNotifications($this->follower));
    }

    private function setUserCallAction($user_id)
    {
        return   $this->follower = User::find($user_id);
    }
    private function setUserFollowing($likeable_id)
    {
        return   $this->following = User::find($likeable_id);
    }

    private function handelLikeAction($action)
    {
        if ($this->event->likeable_type != "Tweet") {
            return false;
        }

        $this->setUserCallAction($this->event->user_id);

        $Tweet = $this->getTweetData($this->event->likeable_id);

        /** @var Tweet $Tweet */

        $ownerOfTweet = $Tweet->to_user;


        $ownerOfTweet->notify(new LikeDislikeNotifications($this->follower, $action, $Tweet));
    }

    private function getTweetData($id)
    {
        return Tweet::find($id);
    }
}
