<?php

namespace App\Services;

use App\Models\Anime;
use App\Models\MediaStudio;
use App\Models\Studio;
use App\Observers\ContributionObserver;
use DB;
use Illuminate\Support\Collection;
use Throwable;

class AnimeBulkUpdater
{
    /**
     * Bulk update the specified attributes for multiple anime.
     *
     * @param Collection $animeIDs
     * @param array      $attributes
     *
     * @return void
     * @throws Throwable
     */
    public static function handle(Collection $animeIDs, array $attributes): void
    {
        DB::transaction(function () use ($animeIDs, $attributes) {
            $recordedColumns = array_values(array_filter(array_keys($attributes), fn (string $column) => Anime::contributionField($column) !== null));
            $previousAnime = empty($recordedColumns) ? collect() : Anime::withoutGlobalScopes()
                ->whereIn('id', $animeIDs)
                ->get(array_merge(['id'], $recordedColumns));

            Anime::withoutGlobalScopes()
                ->whereIn('id', $animeIDs)
                ->update($attributes);

            self::recordChanges($previousAnime, $recordedColumns, $attributes);

            if (array_key_exists('tv_rating_id', $attributes)) {
                $newRatingID = $attributes['tv_rating_id'];

                AnimeTVRatingPropagator::bulkHandle($animeIDs, $newRatingID);
            }

            if (array_key_exists('tv_rating_id', $attributes) || array_key_exists('is_nsfw', $attributes)) {
                Studio::refreshTVRatings(
                    MediaStudio::where('model_type', '=', Anime::class)
                        ->whereIn('model_id', $animeIDs)
                        ->pluck('studio_id')
                );
            }
        });
    }

    /**
     * Record the change to each anime in its history.
     *
     * @param Collection $previousAnime
     * @param array      $columns
     * @param array      $attributes
     *
     * @return void
     */
    private static function recordChanges(Collection $previousAnime, array $columns, array $attributes): void
    {
        $contributionService = app(ContributionService::class);
        $author = ContributionObserver::author();

        foreach ($previousAnime as $anime) {
            $values = [];

            foreach ($columns as $column) {
                $values[$column] = [
                    $anime->contributionValueOf($column, $anime->getAttribute($column)),
                    $anime->contributionValueOf($column, $attributes[$column]),
                ];
            }

            $contributionService->recordApplied($anime, $values, $author);
        }
    }
}
