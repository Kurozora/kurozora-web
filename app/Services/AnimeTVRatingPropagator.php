<?php

namespace App\Services;

use App\Enums\LockScope;
use App\Models\Anime;
use App\Models\Episode;
use App\Models\FieldLock;
use App\Models\Season;
use App\Scopes\TvRatingScope;
use DB;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Throwable;

class AnimeTVRatingPropagator
{
    /**
     * Propagate the TV rating change from the anime to its seasons and episodes.
     *
     * @param Anime $anime
     *
     * @return void
     * @throws Throwable
     */
    public static function handle(Anime $anime): void
    {
        if (!$anime->wasChanged('tv_rating_id') && !$anime->wasChanged('is_nsfw')) {
            return;
        }

        $values = [
            'tv_rating_id' => $anime->tv_rating_id,
            'is_nsfw' => $anime->is_nsfw,
        ];

        DB::transaction(function () use ($anime, $values) {
            self::update(collect([$anime->id]), $values);

            // Re-index
            Episode::withoutGlobalScope(TvRatingScope::class)
                ->with(['mediaStat', 'translations', 'tvRating'])
                ->whereIn('season_id', function ($query) use ($anime) {
                    $query->select('id')
                        ->from('seasons')
                        ->where('anime_id', $anime->id);
                })
                ->searchable();
        });
    }

    /**
     * Bulk propagate the TV rating change from multiple anime to their seasons and episodes.
     *
     * @param Collection $animeIDs
     * @param int        $newRatingID
     *
     * @return void
     * @throws Throwable
     */
    public static function bulkHandle(Collection $animeIDs, int $newRatingID): void
    {
        DB::transaction(function () use ($animeIDs, $newRatingID) {
            self::update($animeIDs, ['tv_rating_id' => $newRatingID]);

            // Re-index
            Episode::withoutGlobalScope(TvRatingScope::class)
                ->whereIn('season_id', function ($query) use ($animeIDs) {
                    $query->select('id')
                        ->from('seasons')
                        ->whereIn('anime_id', $animeIDs);
                })
                ->searchable();
        });
    }

    /**
     * Set the values on the anime's seasons and episodes, except where people locked them.
     *
     * @param Collection $animeIDs
     * @param array      $values
     *
     * @return void
     */
    private static function update(Collection $animeIDs, array $values): void
    {
        foreach ($values as $field => $value) {
            self::withoutLocks(Season::withoutGlobalScopes()->whereIn('anime_id', $animeIDs), $field)
                ->update([$field => $value]);

            self::withoutLocks(Episode::withoutGlobalScopes()->whereIn('season_id', function ($query) use ($animeIDs) {
                $query->select('id')
                    ->from('seasons')
                    ->whereIn('anime_id', $animeIDs);
            }), $field)
                ->update([$field => $value]);
        }
    }

    /**
     * Leave out the entries whose field people locked.
     *
     * @param Builder $query
     * @param string  $field
     *
     * @return Builder
     */
    private static function withoutLocks(Builder $query, string $field): Builder
    {
        $model = $query->getModel();

        return $query->whereNotIn($model->getQualifiedKeyName(), FieldLock::select('model_id')
            ->where('model_type', '=', $model->getMorphClass())
            ->where(fn ($query) => $query->where('field', '=', $field)->orWhereNull('field'))
            ->whereNull('released_at')
            ->whereRaw('(blocks & ?) <> 0', [LockScope::Importers]));
    }
}
