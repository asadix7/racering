<?php

namespace App\Observers;

use App\Events\LikeTableCreateNewActionEvent;
use App\Models\Comment;
use App\Models\like;
use App\Models\User;
use App\Notifications\BlogCommentInteraction;

class LikeablesObserver
{
    protected $shouldCallEvent = ["User", "Tweet"];

    /**
     * Handle the like "created" event.
     *
     * @param  \App\Models\like  $like
     * @return void
     */
    public function created(like $like)
    {
        if (in_array($like->likeable_type, $this->shouldCallEvent)) {
            $action      = $like->action;
            $likeable_id = $like->likeable_id;
            event(new LikeTableCreateNewActionEvent($like));
        }

        if ($like->likeable_type === 'Comment' && $like->action === 'like') {
            $comment = Comment::find($like->likeable_id);
            $actor   = User::find($like->user_id);

            if ($comment && $actor) {
                BlogCommentInteraction::send(BlogCommentInteraction::LIKE, $actor, $comment, $comment);
            }
        }
    }

    /**
     * Handle the like "updated" event.
     *
     * @param  \App\Models\like  $like
     * @return void
     */
    public function updated(like $like)
    {
        //
    }

    /**
     * Handle the like "deleted" event.
     *
     * @param  \App\Models\like  $like
     * @return void
     */
    public function deleted(like $like)
    {
        //
    }

    /**
     * Handle the like "restored" event.
     *
     * @param  \App\Models\like  $like
     * @return void
     */
    public function restored(like $like)
    {
        //
    }

    /**
     * Handle the like "force deleted" event.
     *
     * @param  \App\Models\like  $like
     * @return void
     */
    public function forceDeleted(like $like)
    {
        //
    }
}
