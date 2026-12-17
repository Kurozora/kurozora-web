<?php

namespace App\Observers;

use App\Enums\StaffActionKind;
use App\Models\Comment;
use App\Models\FeedMessage;
use App\Models\MediaRating;
use App\Models\ParentalGuideEntry;
use App\Models\StaffAction;
use App\Models\User;

class ModerationObserver
{
    /**
     * The content flags staff can change.
     *
     * @var string[]
     */
    const array FLAGS = ['is_spoiler', 'is_nsfw', 'is_nsfl', 'is_locked', 'is_hidden'];

    /**
     * Records a staff member deleting someone else's content.
     *
     * @param Comment|FeedMessage|MediaRating|ParentalGuideEntry $model
     *
     * @return void
     */
    public function deleted(Comment|FeedMessage|MediaRating|ParentalGuideEntry $model): void
    {
        $staffMember = $this->staffMemberActingOn($model);

        if ($staffMember === null) {
            return;
        }

        $action = match (true) {
            $model instanceof Comment => StaffActionKind::DeleteComment,
            $model instanceof FeedMessage => StaffActionKind::DeleteFeedMessage,
            $model instanceof MediaRating => StaffActionKind::DeleteRating,
            $model instanceof ParentalGuideEntry => StaffActionKind::DeleteParentalGuideEntry,
        };

        StaffAction::record($action, $model, $staffMember, [
            'user_id' => (int) $model->user_id,
        ]);
    }

    /**
     * Records a staff member changing a Community Pick or a content flag.
     *
     * @param Comment|FeedMessage|MediaRating|ParentalGuideEntry $model
     *
     * @return void
     */
    public function updated(Comment|FeedMessage|MediaRating|ParentalGuideEntry $model): void
    {
        $staffMember = $this->staffMemberActingOn($model);

        if ($staffMember === null) {
            return;
        }

        if ($model instanceof MediaRating && $model->wasChanged('is_elevated')) {
            StaffAction::record($model->is_elevated ? StaffActionKind::MarkCommunityPick : StaffActionKind::RemoveCommunityPick, $model, $staffMember, [
                'user_id' => (int) $model->user_id,
            ]);
        }

        foreach (self::FLAGS as $flag) {
            if ($model->wasChanged($flag)) {
                StaffAction::record(StaffActionKind::ChangeContentFlag, $model, $staffMember, [
                    'user_id' => (int) $model->user_id,
                    'flag' => $flag,
                    'value' => (bool) $model->getAttribute($flag),
                ]);
            }
        }
    }

    /**
     * The signed-in user acting on content someone else wrote.
     *
     * @param Comment|FeedMessage|MediaRating|ParentalGuideEntry $model
     *
     * @return User|null
     */
    private function staffMemberActingOn(Comment|FeedMessage|MediaRating|ParentalGuideEntry $model): ?User
    {
        $user = auth()->user();

        if (!$user instanceof User || $user->id === (int) $model->user_id) {
            return null;
        }

        return $user;
    }
}
