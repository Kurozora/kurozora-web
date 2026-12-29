<?php

namespace App\Traits\Controller;

use App\Models\User;
use App\Models\UserLibrary;
use Closure;
use Illuminate\Database\Eloquent\Builder;

trait ConstrainsToLibrary
{
    /**
     * The constraint scoping a user's titles to library statuses and visible entries.
     *
     * @param string $modelClass
     * @param User   $user
     * @param array  $libraryStatuses
     * @param array  $excludedLibraryStatuses
     *
     * @return Closure
     */
    protected function libraryConstraint(string $modelClass, User $user, array $libraryStatuses = [], array $excludedLibraryStatuses = []): Closure
    {
        return function (Builder $query) use ($modelClass, $user, $libraryStatuses, $excludedLibraryStatuses) {
            $query->when(!empty($libraryStatuses), function ($query) use ($modelClass, $user, $libraryStatuses) {
                $query->join(UserLibrary::TABLE_NAME, function ($join) use ($modelClass, $user, $libraryStatuses) {
                    $join->on(UserLibrary::TABLE_NAME . '.trackable_id', '=', $modelClass::TABLE_NAME . '.id')
                        ->where(UserLibrary::TABLE_NAME . '.user_id', '=', $user->id)
                        ->where(UserLibrary::TABLE_NAME . '.trackable_type', '=', $modelClass)
                        ->whereIn(UserLibrary::TABLE_NAME . '.status', $libraryStatuses)
                        ->whereNull(UserLibrary::TABLE_NAME . '.deleted_at');
                });
            })
                ->when(!empty($excludedLibraryStatuses), function ($query) use ($modelClass, $user, $excludedLibraryStatuses) {
                    $query->whereNotExists(function ($subQuery) use ($modelClass, $user, $excludedLibraryStatuses) {
                        $subQuery->from(UserLibrary::TABLE_NAME)
                            ->whereColumn(UserLibrary::TABLE_NAME . '.trackable_id', $modelClass::TABLE_NAME . '.id')
                            ->where(UserLibrary::TABLE_NAME . '.trackable_type', '=', $modelClass)
                            ->where(UserLibrary::TABLE_NAME . '.user_id', '=', $user->id)
                            ->whereIn(UserLibrary::TABLE_NAME . '.status', $excludedLibraryStatuses)
                            ->whereNull(UserLibrary::TABLE_NAME . '.deleted_at');
                    });
                })
                ->when(auth()->id() !== $user->id, function ($query) use ($modelClass, $user) {
                    $query->whereExists(function ($subQuery) use ($modelClass, $user) {
                        $subQuery->from(UserLibrary::TABLE_NAME)
                            ->whereColumn(UserLibrary::TABLE_NAME . '.trackable_id', $modelClass::TABLE_NAME . '.id')
                            ->where(UserLibrary::TABLE_NAME . '.trackable_type', '=', $modelClass)
                            ->where(UserLibrary::TABLE_NAME . '.user_id', '=', $user->id)
                            ->where(UserLibrary::TABLE_NAME . '.is_hidden', '=', false)
                            ->whereNull(UserLibrary::TABLE_NAME . '.deleted_at');
                    });
                });
        };
    }
}
