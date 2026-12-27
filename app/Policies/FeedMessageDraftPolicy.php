<?php

namespace App\Policies;

use App\Models\FeedMessageDraft;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class FeedMessageDraftPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can update the model.
     *
     * @param User             $user
     * @param FeedMessageDraft $feedMessageDraft
     *
     * @return bool
     */
    public function update(User $user, FeedMessageDraft $feedMessageDraft): bool
    {
        return $user->id === (int) $feedMessageDraft->user_id;
    }

    /**
     * Determine whether the user can delete the model.
     *
     * @param User             $user
     * @param FeedMessageDraft $feedMessageDraft
     *
     * @return bool
     */
    public function delete(User $user, FeedMessageDraft $feedMessageDraft): bool
    {
        return $user->id === (int) $feedMessageDraft->user_id;
    }
}
