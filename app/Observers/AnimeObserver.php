<?php

namespace App\Observers;

use App\Models\Anime;
use App\Models\Episode;
use App\Models\PreviousSlug;
use App\Models\Season;
use App\Services\AnimeTVRatingPropagator;
use Illuminate\Database\Eloquent\Builder;
use Throwable;

class AnimeObserver
{
    /**
     * Handle the Anime "created" event.
     */
    public function created(Anime $anime): void
    {
        //
    }

    /**
     * Handle the Anime "updated" event.
     *
     * @throws Throwable
     */
    public function updated(Anime $anime): void
    {
        if ($anime->wasChanged('slug') && $anime->getOriginal('slug') !== null) {
            PreviousSlug::recordChange($anime, $anime->getOriginal('slug'), $anime->slug);
        }

        AnimeTVRatingPropagator::handle($anime);
    }

    /**
     * Handle the Anime "deleted" event.
     */
    public function deleted(Anime $anime): void
    {
        if (!$anime->isForceDeleting()) {
            self::episodesOf($anime)->unsearchable();
        }
    }

    /**
     * Handle the Anime "restored" event.
     */
    public function restored(Anime $anime): void
    {
        self::episodesOf($anime)->whereNull(Episode::TABLE_NAME . '.deleted_at')->searchable();
    }

    /**
     * The anime's episodes, whether or not they're deleted.
     *
     * @param Anime $anime
     *
     * @return Builder
     */
    private static function episodesOf(Anime $anime): Builder
    {
        return Episode::withoutGlobalScopes()
            ->whereIn('season_id', Season::withoutGlobalScopes()->where('anime_id', '=', $anime->id)->select('id'));
    }

    /**
     * Handle the Anime "force deleting" event.
     */
    public function forceDeleting(Anime $anime): void
    {
        $anime->episodes()->unsearchable();
    }

    /**
     * Handle the Anime "force deleted" event.
     */
    public function forceDeleted(Anime $anime): void
    {
        //
    }
}
