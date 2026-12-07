<?php

namespace App\Policies;

use App\Models\LibraryEmbed;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class LibraryEmbedPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view the library embed.
     *
     * @param User         $user
     * @param LibraryEmbed $libraryEmbed
     *
     * @return bool
     */
    public function view(User $user, LibraryEmbed $libraryEmbed): bool
    {
        return $user->id === $libraryEmbed->user_id;
    }

    /**
     * Determine whether the user can update the library embed.
     *
     * @param User         $user
     * @param LibraryEmbed $libraryEmbed
     *
     * @return bool
     */
    public function update(User $user, LibraryEmbed $libraryEmbed): bool
    {
        return $user->id === $libraryEmbed->user_id;
    }

    /**
     * Determine whether the user can delete the library embed.
     *
     * @param User         $user
     * @param LibraryEmbed $libraryEmbed
     *
     * @return bool
     */
    public function delete(User $user, LibraryEmbed $libraryEmbed): bool
    {
        return $user->id === $libraryEmbed->user_id;
    }
}
