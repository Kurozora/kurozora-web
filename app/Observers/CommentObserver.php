<?php

namespace App\Observers;

use App\Models\Comment;

class CommentObserver
{
    /**
     * Handle the Comment "created" event.
     *
     * @param Comment $comment
     *
     * @return void
     */
    public function created(Comment $comment): void
    {
        if ($comment->comment_id === null) {
            return;
        }

        Comment::whereKey($comment->comment_id)
            ->increment('replies_count');
    }

    /**
     * Handle the Comment "deleting" event.
     *
     * @param Comment $comment
     *
     * @return void
     */
    public function deleting(Comment $comment): void
    {
        // The reply stopped counting when it was first deleted.
        if ($comment->comment_id === null || $comment->trashed()) {
            return;
        }

        Comment::whereKey($comment->comment_id)
            ->where('replies_count', '>', 0)
            ->decrement('replies_count');
    }

    /**
     * Handle the Comment "restored" event.
     *
     * @param Comment $comment
     *
     * @return void
     */
    public function restored(Comment $comment): void
    {
        $this->created($comment);
    }

    /**
     * Handle the Comment "forceDeleted" event.
     *
     * @param Comment $comment
     *
     * @return void
     */
    public function forceDeleted(Comment $comment): void
    {
        $comment->reactions()->delete();
        $comment->mentionModels()->delete();
    }
}
