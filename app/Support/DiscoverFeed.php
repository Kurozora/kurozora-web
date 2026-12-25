<?php

namespace App\Support;

use App\Enums\UserLibraryStatus;
use App\Models\Anime;
use App\Models\Game;
use App\Models\Manga;
use App\Models\MediaGenre;
use App\Models\MediaRating;
use App\Models\User;
use App\Models\UserLibrary;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\Cache;
use Jaybizzle\CrawlerDetect\CrawlerDetect;

class DiscoverFeed
{
    /**
     * The number of top-ranked titles the feed is drawn from.
     */
    private const int POOL_SIZE = 100;

    /**
     * The number of neutral entries a genre's score is averaged with.
     */
    private const int GENRE_SCORE_DAMPING = 5;

    /**
     * Returns the kind of title the feed shows for the day.
     *
     * @return class-string
     */
    public static function model(): string
    {
        $models = [Anime::class, Manga::class, Game::class];
        $seed = now()->format('Y-m-d') . '-discover-kind';
        $index = hexdec(substr(md5($seed), 0, 8)) % count($models);

        return $models[$index];
    }

    /**
     * Returns the ordered title ids of the day's feed.
     *
     * @param class-string $modelClass
     * @param User|null    $user
     *
     * @return int[]
     */
    public static function ids(string $modelClass, ?User $user): array
    {
        $day = now()->format('Y-m-d');
        $cacheKey = implode(':', [
            'discover',
            $modelClass::TABLE_NAME,
            $day,
            request()->tvRating(),
            (new CrawlerDetect)->isCrawler() ? 'crawler' : 'visitor',
            $user === null ? 'guest' : $user->id . ':' . $user->state_version,
        ]);

        return Cache::remember($cacheKey, now()->addHour(), function () use ($modelClass, $user, $day) {
            $ids = $modelClass::where('rank_total', '!=', 0)
                ->when($user, function ($query, $user) {
                    $query->whereDoesntHave('library', function ($query) use ($user) {
                        $query->where('user_id', '=', $user->id);
                    });
                })
                ->orderBy('rank_total')
                ->take(self::POOL_SIZE)
                ->pluck('id');

            $preferences = $user === null ? [] : self::preferences($modelClass, $ids->all(), self::genreScores($user));

            return $ids
                ->sortBy(fn (int $id) => ($preferences[$id] ?? 0) + hexdec(substr(md5($day . '-' . $id), 0, 8)) / 0xffffffff)
                ->values()
                ->all();
        });
    }

    /**
     * Returns each title's relative place by genre score.
     *
     * @param class-string      $modelClass
     * @param int[]             $ids
     * @param array<int, float> $genreScores
     *
     * @return array<int, float>
     */
    private static function preferences(string $modelClass, array $ids, array $genreScores): array
    {
        if (empty($genreScores) || empty($ids)) {
            return [];
        }

        $genreIDs = MediaGenre::query()
            ->where('model_type', '=', (new $modelClass)->getMorphClass())
            ->whereIn('model_id', $ids)
            ->toBase()
            ->get(['model_id', 'genre_id'])
            ->groupBy('model_id');

        return collect($ids)
            ->sortByDesc(fn (int $id) => $genreIDs->get($id)?->avg(fn (object $row) => $genreScores[$row->genre_id] ?? 0) ?? 0)
            ->values()
            ->flip()
            ->map(fn (int $place) => $place / count($ids))
            ->all();
    }

    /**
     * Returns the user's genre scores from their library entries and ratings.
     *
     * @param User $user
     *
     * @return array<int, float>
     */
    private static function genreScores(User $user): array
    {
        return Cache::remember('discover-genres:' . $user->id, now()->addDay(), function () use ($user) {
            $library = UserLibrary::TABLE_NAME;
            $genres = MediaGenre::TABLE_NAME;
            $ratings = MediaRating::TABLE_NAME;

            return UserLibrary::query()
                ->toBase()
                ->join($genres, function (JoinClause $join) use ($library, $genres) {
                    $join->on($genres . '.model_type', '=', $library . '.trackable_type')
                        ->on($genres . '.model_id', '=', $library . '.trackable_id')
                        ->whereNull($genres . '.deleted_at');
                })
                ->leftJoin($ratings, function (JoinClause $join) use ($library, $ratings) {
                    $join->on($ratings . '.model_type', '=', $library . '.trackable_type')
                        ->on($ratings . '.model_id', '=', $library . '.trackable_id')
                        ->on($ratings . '.user_id', '=', $library . '.user_id');
                })
                ->where($library . '.user_id', '=', $user->id)
                ->groupBy($genres . '.genre_id')
                ->selectRaw(
                    "$genres.genre_id, SUM(CASE
                        WHEN $ratings.rating > 0 THEN $ratings.rating - ?
                        WHEN $library.status IN (?, ?) THEN 1
                        WHEN $library.status IN (?, ?) THEN -1
                        ELSE 0.5
                    END) / (COUNT(*) + ?) AS score",
                    [
                        MediaRating::MAX_RATING_VALUE / 2,
                        UserLibraryStatus::InProgress,
                        UserLibraryStatus::Completed,
                        UserLibraryStatus::Dropped,
                        UserLibraryStatus::Ignored,
                        self::GENRE_SCORE_DAMPING,
                    ]
                )
                ->pluck('score', 'genre_id')
                ->map(fn ($score) => (float) $score)
                ->all();
        });
    }
}
