<?php

namespace App\Policies;

use App\Models\MediaCast;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Auth\Access\Response;

class MediaCastPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any models.
     *
     * @param User $user
     * @return Response|bool
     */
    public function viewAny(User $user): Response|bool
    {
        return true;
    }

    /**
     * Determine whether the user can view the model.
     *
     * @param User $user
     * @param MediaCast $mediaCast
     * @return Response|bool
     */
    public function view(User $user, MediaCast $mediaCast): Response|bool
    {
        return true;
    }

    /**
     * Determine whether the user can create models.
     *
     * @param User $user
     * @return Response|bool
     */
    public function create(User $user): Response|bool
    {
        return $user->can('createMediaCast');
    }

    /**
     * Determine whether the user can update the model.
     *
     * @param User $user
     * @param MediaCast $mediaCast
     * @return Response|bool
     */
    public function update(User $user, MediaCast $mediaCast): Response|bool
    {
        return $user->can('updateMediaCast');
    }

    /**
     * Determine whether the user can delete the model.
     *
     * @param User $user
     * @param MediaCast $mediaCast
     * @return Response|bool
     */
    public function delete(User $user, MediaCast $mediaCast): Response|bool
    {
        return $user->can('deleteMediaCast');
    }

    /**
     * Determine whether the user can restore the model.
     *
     * @param User $user
     * @param MediaCast $mediaCast
     * @return Response|bool
     */
    public function restore(User $user, MediaCast $mediaCast): Response|bool
    {
        return $user->can('restoreMediaCast');
    }

    /**
     * Determine whether the user can permanently delete the model.
     *
     * @param User $user
     * @param MediaCast $mediaCast
     * @return Response|bool
     */
    public function forceDelete(User $user, MediaCast $mediaCast): Response|bool
    {
        return $user->can('forceDeleteMediaCast');
    }
}
