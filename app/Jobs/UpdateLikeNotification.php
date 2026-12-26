<?php

namespace App\Jobs;

use App\Enums\ReactionType;
use App\Models\FeedMessage;
use App\Models\User;
use App\Services\LikeNotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;

class UpdateLikeNotification implements ShouldQueue
{
    use Dispatchable, Queueable;

    /**
     * The id of the user who liked or unliked the message.
     *
     * @var int
     */
    protected int $likerID;

    /**
     * The id of the message.
     *
     * @var int
     */
    protected int $feedMessageID;

    /**
     * Create a new job instance.
     *
     * @param int $likerID
     * @param int $feedMessageID
     */
    public function __construct(int $likerID, int $feedMessageID)
    {
        $this->likerID = $likerID;
        $this->feedMessageID = $feedMessageID;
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
        $feedMessage = FeedMessage::with('user')->find($this->feedMessageID);

        if ($liker === null || $feedMessage === null) {
            return;
        }

        // Jobs of quick taps can run out of order.
        if ($liker->hasReactedTo($feedMessage, ReactionType::Heart())) {
            $likeNotifications->add($liker, $feedMessage);
        } else {
            $likeNotifications->remove($liker, $feedMessage);
        }
    }
}
