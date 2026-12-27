<?php

namespace App\Policies;

use App\Models\PostDraft;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class PostDraftPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can update the model.
     *
     * @param User      $user
     * @param PostDraft $postDraft
     *
     * @return bool
     */
    public function update(User $user, PostDraft $postDraft): bool
    {
        return $user->id === (int) $postDraft->user_id;
    }

    /**
     * Determine whether the user can delete the model.
     *
     * @param User      $user
     * @param PostDraft $postDraft
     *
     * @return bool
     */
    public function delete(User $user, PostDraft $postDraft): bool
    {
        return $user->id === (int) $postDraft->user_id;
    }
}
