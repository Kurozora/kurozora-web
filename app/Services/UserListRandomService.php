<?php

namespace App\Services;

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
     * @param string   $modelClass
     * @param int|null $status
     *
     * @return Model|null
     */
    public function library(User $user, string $modelClass, ?int $status): ?Model
    {
        return $user->whereTracked($modelClass)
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
     * @param User   $user
     * @param string $modelClass
     *
     * @return Model|null
     */
    public function favorite(User $user, string $modelClass): ?Model
    {
        return $user->whereFavorited($modelClass)
            ->tap($this->libraryConstraint($modelClass, $user))
            ->inRandomOrder()
            ->first();
    }

    /**
     * A random title from a person's reminders, without the hidden ones for other viewers.
     *
     * @param User   $user
     * @param string $modelClass
     *
     * @return Model|null
     */
    public function reminder(User $user, string $modelClass): ?Model
    {
        return $user->whereReminded($modelClass)
            ->tap($this->libraryConstraint($modelClass, $user))
            ->inRandomOrder()
            ->first();
    }
}
