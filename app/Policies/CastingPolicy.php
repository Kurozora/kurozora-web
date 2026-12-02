<?php

namespace App\Policies;

use App\Models\Casting;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Auth\Access\Response;

class CastingPolicy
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
     * @param Casting $casting
     * @return Response|bool
     */
    public function view(User $user, Casting $casting): Response|bool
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
        return $user->can('createCasting');
    }

    /**
     * Determine whether the user can update the model.
     *
     * @param User $user
     * @param Casting $casting
     * @return Response|bool
     */
    public function update(User $user, Casting $casting): Response|bool
    {
        return $user->can('updateCasting');
    }

    /**
     * Determine whether the user can delete the model.
     *
     * @param User $user
     * @param Casting $casting
     * @return Response|bool
     */
    public function delete(User $user, Casting $casting): Response|bool
    {
        return $user->can('deleteCasting');
    }

    /**
     * Determine whether the user can restore the model.
     *
     * @param User $user
     * @param Casting $casting
     * @return Response|bool
     */
    public function restore(User $user, Casting $casting): Response|bool
    {
        return $user->can('restoreCasting');
    }

    /**
     * Determine whether the user can permanently delete the model.
     *
     * @param User $user
     * @param Casting $casting
     * @return Response|bool
     */
    public function forceDelete(User $user, Casting $casting): Response|bool
    {
        return $user->can('forceDeleteCasting');
    }
}
