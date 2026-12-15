<?php

namespace App\Policies;

use App\Models\User;
use App\Nova\User as UserResource;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Auth\Access\Response;
use Laravel\Nova\Actions\Action;

class UserAccountPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any accounts.
     *
     * @param User $user
     * @return Response|bool
     */
    public function viewAny(User $user): Response|bool
    {
        return $user->can('moderate') || $user->can('administer');
    }

    /**
     * Determine whether the user can view the account.
     *
     * @param User         $user
     * @param UserResource $userResource
     * @return Response|bool
     */
    public function view(User $user, UserResource $userResource): Response|bool
    {
        return $user->can('moderate') || $user->can('administer');
    }

    /**
     * Determine whether the user can create accounts.
     *
     * @param User $user
     * @return Response|bool
     */
    public function create(User $user): Response|bool
    {
        return $user->can('administer');
    }

    /**
     * Determine whether the user can replicate the account.
     *
     * @param User         $user
     * @param UserResource $userResource
     * @return Response|bool
     */
    public function replicate(User $user, UserResource $userResource): Response|bool
    {
        return false;
    }

    /**
     * Determine whether the user can update the account.
     *
     * @param User         $user
     * @param UserResource $userResource
     * @return Response|bool
     */
    public function update(User $user, UserResource $userResource): Response|bool
    {
        return $user->can('administer') && !$userResource->resource->holdsUserRoles();
    }

    /**
     * Determine whether the user can delete the account.
     *
     * @param User         $user
     * @param UserResource $userResource
     * @return Response|bool
     */
    public function delete(User $user, UserResource $userResource): Response|bool
    {
        return false;
    }

    /**
     * Determine whether the user can restore the account.
     *
     * @param User         $user
     * @param UserResource $userResource
     * @return Response|bool
     */
    public function restore(User $user, UserResource $userResource): Response|bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the account.
     *
     * @param User         $user
     * @param UserResource $userResource
     * @return Response|bool
     */
    public function forceDelete(User $user, UserResource $userResource): Response|bool
    {
        return false;
    }

    /**
     * Determine whether the user can run the action on the account.
     *
     * @param User         $user
     * @param UserResource $userResource
     * @param Action       $action
     * @return Response|bool
     */
    public function runAction(User $user, UserResource $userResource, Action $action): Response|bool
    {
        return $user->can('moderate') || $user->can('administer');
    }
}
