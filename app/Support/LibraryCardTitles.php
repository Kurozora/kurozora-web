<?php

namespace App\Support;

use App\Models\User;
use App\Services\ProfileShowcaseService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class LibraryCardTitles
{
    /**
     * Returns the titles the signed-in user can put on their card.
     *
     * @param User     $user
     * @param int      $kind
     * @param int|null $status
     * @param string   $search
     *
     * @return LengthAwarePaginator
     */
    public static function paginate(User $user, int $kind, ?int $status, string $search): LengthAwarePaginator
    {
        $criteria = new SearchCriteria();
        $criteria->search = trim($search);
        $criteria->order = ['my_rating' => ['selected' => 'desc']];
        $belongsToUser = fn ($query) => $query->where('user_id', '=', $user->id);

        return new SearchIndex(ProfileShowcaseService::TYPES[$kind], $criteria)
            ->libraryKind($kind)
            ->library($user, $status === null ? ProfileShowcaseService::STATUSES : [$status], true)
            ->hydrate(fn ($query) => $query->with([
                'media',
                'translation',
                'library' => $belongsToUser,
                'mediaRatings' => $belongsToUser,
            ]))
            ->paginate();
    }
}
