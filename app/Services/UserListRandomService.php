<?php

namespace App\Services;

use App\Enums\UserLibraryKind;
use App\Models\User;
use App\Models\UserLibrary;
use App\Traits\Controller\ConstrainsToLibrary;
use Illuminate\Database\Eloquent\Model;

class UserListRandomService
{
    use ConstrainsToLibrary;

    /**
     * A random title from a person's library, without the hidden ones for other viewers.
     *
     * @param User     $user
     * @param int      $kind
     * @param int|null $status
     *
     * @return Model|null
     */
    public function library(User $user, int $kind, ?int $status): ?Model
    {
        return UserLibraryKind::constrain($user->whereTracked(UserLibraryKind::modelClass($kind)), $kind)
            ->when(auth()->id() !== $user->id, function ($query) {
                $query->where(UserLibrary::TABLE_NAME . '.is_hidden', '=', false);
            })
            ->when($status !== null, function ($query) use ($status) {
                $query->where(UserLibrary::TABLE_NAME . '.status', '=', $status);
            })
            ->withoutIgnoreList()
            ->inRandomOrder()
            ->first();
    }

    /**
     * A random title from a person's favorites, without the hidden ones for other viewers.
     *
     * @param User $user
     * @param int  $kind
     *
     * @return Model|null
     */
    public function favorite(User $user, int $kind): ?Model
    {
        $modelClass = UserLibraryKind::modelClass($kind);

        return UserLibraryKind::constrain($user->whereFavorited($modelClass), $kind)
            ->tap($this->libraryConstraint($modelClass, $user))
            ->inRandomOrder()
            ->first();
    }

    /**
     * A random title from a person's reminders, without the hidden ones for other viewers.
     *
     * @param User $user
     * @param int  $kind
     *
     * @return Model|null
     */
    public function reminder(User $user, int $kind): ?Model
    {
        $modelClass = UserLibraryKind::modelClass($kind);

        return UserLibraryKind::constrain($user->whereReminded($modelClass), $kind)
            ->tap($this->libraryConstraint($modelClass, $user))
            ->inRandomOrder()
            ->first();
    }
}
