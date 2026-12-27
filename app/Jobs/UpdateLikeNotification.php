<?php

namespace App\Jobs;

use App\Enums\ReactionType;
use App\Models\Post;
use App\Models\User;
use App\Services\LikeNotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;

class UpdateLikeNotification implements ShouldQueue
{
    use Dispatchable, Queueable;

    /**
     * The id of the user who liked or unliked the post.
     *
     * @var int
     */
    protected int $likerID;

    /**
     * The id of the post.
     *
     * @var int
     */
    protected int $postID;

    /**
     * Create a new job instance.
     *
     * @param int $likerID
     * @param int $postID
     */
    public function __construct(int $likerID, int $postID)
    {
        $this->likerID = $likerID;
        $this->postID = $postID;
    }

    /**
     * Execute the job.
     *
     * @param LikeNotificationService $likeNotifications
     *
     * @return void
     */
    public function handle(LikeNotificationService $likeNotifications): void
    {
        $liker = User::find($this->likerID);
        $post = Post::with('user')->find($this->postID);

        if ($liker === null || $post === null) {
            return;
        }

        // Jobs of quick taps can run out of order.
        if ($liker->hasReactedTo($post, ReactionType::Heart())) {
            $likeNotifications->add($liker, $post);
        } else {
            $likeNotifications->remove($liker, $post);
        }
    }
}
