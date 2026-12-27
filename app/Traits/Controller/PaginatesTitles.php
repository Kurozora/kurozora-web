<?php

namespace App\Traits\Controller;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;

trait PaginatesTitles
{
    /**
     * Eager load the relations the lockups of the titles of a query need.
     *
     * @param Builder|Relation $query
     *
     * @return Builder|Relation
     */
    protected function hydrateTitles(Builder|Relation $query): Builder|Relation
    {
        return $query
            ->with(['genres', 'media', 'mediaStat', 'themes', 'translation'])
            ->when(auth()->user(), function ($query, $user) {
                $query->with(['library' => function ($query) use ($user) {
                    $query->where('user_id', '=', $user->id);
                }]);
            });
    }

    /**
     * The keys of the titles with the given slugs.
     *
     * @param string $modelClass
     * @param array  $slugs
     *
     * @return array
     */
    protected function titleIDs(string $modelClass, array $slugs): array
    {
        return $modelClass::whereIn('slug', $slugs)
            ->pluck('id')
            ->all();
    }

    /**
     * Eager load the relations the lockups of the episodes of a query need.
     *
     * @param Builder|Relation $query
     *
     * @return Builder|Relation
     */
    protected function hydrateEpisodes(Builder|Relation $query): Builder|Relation
    {
        return $query
            ->with([
                'anime' => function ($query) {
                    $query->withoutGlobalScopes()
                        ->with(['media', 'translation']);
                },
                'media',
                'season' => function ($query) {
                    $query->withoutGlobalScopes()
                        ->with(['translation']);
                },
                'translation',
            ])
            ->when(auth()->user(), function ($query, $user) {
                $query->withCount([
                    'userWatchedEpisodes as viewingsCount' => function ($query) use ($user) {
                        $query->where('user_id', $user->id)
                            ->completed();
                    },
                ]);
            });
    }
}
