<?php

namespace App\Notifications;

use App\Models\BlogPost;
use App\Models\Comment;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * Tells the author of a blog comment that someone replied to it or liked it.
 */
class BlogCommentInteraction extends Notification
{
    use Queueable;

    public const REPLY = 'reply';
    public const LIKE  = 'like';

    public function __construct(
        public string $action,
        public User $actor,
        public Comment $comment,
        public BlogPost $post
    ) {
    }

    /**
     * Notify the owner of $target. $comment is the comment the link opens:
     * the new reply, or the liked comment itself.
     */
    public static function send(string $action, User $actor, Comment $target, Comment $comment): void
    {
        $owner = $target->user;
        $post  = $comment->commentable;

        if (!$post instanceof BlogPost || !$owner || $owner->id === $actor->id || $owner->isOnYourBlockList($actor->id)) {
            return;
        }

        // Un-like followed by like must not notify twice
        if ($action === self::LIKE && $owner->notifications()
                ->where('type', self::class)
                ->where('data->action', self::LIKE)
                ->where('data->actor_id', $actor->id)
                ->where('data->comment_id', $comment->id)
                ->exists()) {
            return;
        }

        $owner->notify(new self($action, $actor, $comment, $post));
    }

    public function via($notifiable)
    {
        return ['database'];
    }

    public function toArray($notifiable)
    {
        $verb = $this->action === self::REPLY ? 'به نظر شما پاسخ داد' : 'نظر شما را پسندید';
        $url  = $this->post->url() . "?did={$this->comment->id}#comment-{$this->comment->id}";

        $title = $this->actor->displayName() . ' ' . $verb;

        return [
            'title'      => $title,
            // The bell menu shows only the text, so it has to say who did what
            'text'       => e($title) . ' در پست <a href="' . e($url) . '">' . e($this->post->title) . '</a>',
            'type'       => $this->action === self::REPLY ? 'پاسخ به نظر' : 'پسندیدن نظر',
            'url'        => $url,
            'action'     => $this->action,
            'actor_id'   => $this->actor->id,
            'comment_id' => $this->comment->id,
        ];
    }
}
