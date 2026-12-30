<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\Response;

class CommentPolicy extends ModerationPolicy
{
    /**
     * Determine whether the user can delete the model.
     *
     * @param User  $user
     * @param mixed $model
     * @return Response|bool
     */
    public function delete(User $user, mixed $model): Response|bool
    {
        return $user->id === (int) $model->user_id || $user->can('moderate');
    }
}
