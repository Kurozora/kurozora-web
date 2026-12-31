<?php

namespace App\Traits\Controller;

use App\Enums\TrailerSort;
use App\Enums\UserLibraryKind;
use App\Models\Video;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphTo;

trait QueriesTrailers
{
    /**
     * The number of days a video counts as a recent release.
     */
    protected const int TRENDING_DAYS = 30;

    /**
     * The model class of a library kind.
     *
     * @param int $kind
     *
     * @return string
     */
    abstract protected function modelClass(int $kind): string;

    /**
     * The query of the videos the kind, sort and matched titles allow.
     *
     * @param int        $kind
     * @param int        $sort
     * @param array|null $parentIds
     *
     * @return Builder
     */
    protected function videoQuery(int $kind, int $sort, ?array $parentIds): Builder
    {
        $modelClass = $this->modelClass($kind);
        $releaseDateColumn = $kind === UserLibraryKind::Game ? 'published_at' : 'started_at';
        $user = auth()->user();

        return Video::whereHasMorph('videoable', [$modelClass], function (Builder $query) use ($kind, $modelClass, $sort, $parentIds, $releaseDateColumn) {
            UserLibraryKind::constrain($query, $kind);

            if ($sort === TrailerSort::MostAnticipated) {
                $query->whereDate($modelClass::TABLE_NAME . '.' . $releaseDateColumn, '>', today());
            }

            if ($parentIds !== null) {
                $query->whereIn($modelClass::TABLE_NAME . '.id', $parentIds);
            }
        })
            ->whereIn(Video::TABLE_NAME . '.id', $this->representativeVideoIds($modelClass))
            ->with(['videoable' => function (MorphTo $morphTo) use ($modelClass, $user) {
                $morphTo->morphWith([
                    $modelClass => [
                        'genres',
                        'media',
                        'mediaStat',
                        'translation',
                        'library' => function ($query) use ($user) {
                            $query->where('user_id', '=', $user?->id);
                        },
                    ],
                ]);
            }]);
    }

    /**
     * The ids of the one video that stands in for each title.
     *
     * @param string $modelClass
     *
     * @return Builder
     */
    protected function representativeVideoIds(string $modelClass): Builder
    {
        $ranked = Video::selectRaw('id, ROW_NUMBER() OVER (PARTITION BY videoable_id ORDER BY published_at DESC, id DESC) AS ranking')
            ->where('videoable_type', '=', $modelClass);

        return Video::withoutGlobalScopes()
            ->select('id')
            ->fromSub($ranked, 'ranked')
            ->where('ranking', '=', 1);
    }

    /**
     * Limits and orders the given query the way the sort presents videos.
     *
     * @param Builder $query
     * @param int     $sort
     *
     * @return Builder
     */
    protected function applyTrailerSort(Builder $query, int $sort): Builder
    {
        $tableName = Video::TABLE_NAME;
        $publishedAt = $tableName . '.published_at';

        if ($sort === TrailerSort::Trending) {
            $query->whereBetween($publishedAt, [today()->subDays(self::TRENDING_DAYS), now()]);
        }

        match ($sort) {
            TrailerSort::JustAdded => $query->orderByDesc($publishedAt)
                ->orderByDesc($tableName . '.id'),
            default => $query->orderByDesc($tableName . '.view_count')
                ->orderByDesc($tableName . '.id'),
        };

        return $query;
    }
}
