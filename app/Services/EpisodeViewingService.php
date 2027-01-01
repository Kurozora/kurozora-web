<?php

namespace App\Services;

use App\Enums\ViewingDatePrecision;
use App\Enums\ViewingSource;
use App\Enums\WatchState;
use App\Models\Episode;
use App\Models\User;
use App\Models\UserWatchedEpisode;
use App\Support\LibraryEdits;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class EpisodeViewingService
{
    /**
     * The number of seconds an unwatched episode can get its viewings back.
     *
     * @var int
     */
    const int RESTORE_SECONDS = 30;

    /**
     * The number of rows inserted per query.
     *
     * @var int
     */
    const int INSERT_CHUNK_SIZE = 1000;

    /**
     * Marks the given episodes as watched.
     *
     * @param User             $user
     * @param Collection|array $episodeIDs
     * @param ViewingSource    $source
     * @param Carbon|null      $completedAt
     * @param bool             $restores
     * @param Carbon|null      $editedAt
     *
     * @return Collection
     * @throws Throwable
     */
    public function markWatched(User $user, Collection|array $episodeIDs, ViewingSource $source, ?Carbon $completedAt = null, bool $restores = true, ?Carbon $editedAt = null): Collection
    {
        $episodeIDs = $this->normalize($episodeIDs);

        if ($episodeIDs->isEmpty()) {
            return collect();
        }

        return DB::transaction(function () use ($user, $episodeIDs, $source, $completedAt, $restores, $editedAt) {
            $watchedIDs = $user->userWatchedEpisodes()
                ->completed()
                ->whereIn('episode_id', $episodeIDs)
                ->distinct()
                ->pluck('episode_id');
            $unwatchedIDs = $episodeIDs->diff($watchedIDs)->values();

            if ($unwatchedIDs->isEmpty()) {
                return collect();
            }

            $restoredIDs = $restores ? $this->restore($user, $unwatchedIDs) : collect();
            $remainingIDs = $unwatchedIDs->diff($restoredIDs)->values();
            $batchID = $remainingIDs->count() > 1 ? (string) Str::ulid() : null;
            $attributes = $this->completedAttributes($source, $completedAt ?? $editedAt ?? now(), ViewingDatePrecision::Exact(), $batchID);

            // An unfinished play becomes the episode's viewing.
            $inProgressIDs = $user->userWatchedEpisodes()
                ->inProgress()
                ->whereIn('episode_id', $remainingIDs)
                ->when($editedAt, fn ($query) => $query->where('updated_at', '<=', LibraryEdits::deadline($editedAt)))
                ->distinct()
                ->pluck('episode_id');

            if ($inProgressIDs->isNotEmpty()) {
                $user->userWatchedEpisodes()
                    ->inProgress()
                    ->whereIn('episode_id', $inProgressIDs)
                    ->update($attributes + ['updated_at' => $editedAt ?? now()]);
            }

            $this->insert($user, $remainingIDs->diff($inProgressIDs), $attributes, 1, $editedAt);

            $user->bumpStateVersion();
            $this->evaluateAchievements($user);

            return $unwatchedIDs;
        });
    }

    /**
     * Marks the given episodes as unwatched.
     *
     * @param User             $user
     * @param Collection|array $episodeIDs
     * @param Carbon|null      $editedAt
     *
     * @return Collection
     * @throws Throwable
     */
    public function markUnwatched(User $user, Collection|array $episodeIDs, ?Carbon $editedAt = null): Collection
    {
        $episodeIDs = $this->normalize($episodeIDs);

        if ($episodeIDs->isEmpty()) {
            return collect();
        }

        return DB::transaction(function () use ($user, $episodeIDs, $editedAt) {
            $rows = $user->userWatchedEpisodes()
                ->whereIn('episode_id', $episodeIDs)
                ->when($editedAt, fn ($query) => $query->where('updated_at', '<=', LibraryEdits::deadline($editedAt)))
                ->get();

            if ($rows->isEmpty()) {
                return collect();
            }

            $snapshots = $rows->groupBy('episode_id')
                ->mapWithKeys(function (Collection $episodeRows, int $episodeID) use ($user) {
                    return [
                        $this->restoreKey($user, $episodeID) => $episodeRows->map(function (UserWatchedEpisode $row) {
                            return Arr::except($row->getRawOriginal(), ['id']);
                        })->values()->all(),
                    ];
                });

            $user->userWatchedEpisodes()
                ->whereKey($rows->modelKeys())
                ->delete();

            $user->bumpStateVersion();

            // The removed rows stay restorable for a short moment.
            DB::afterCommit(function () use ($snapshots) {
                Cache::putMany($snapshots->all(), self::RESTORE_SECONDS);
            });

            return $rows->pluck('episode_id')->unique()->values();
        });
    }

    /**
     * Adds completed viewings to an episode.
     *
     * @param User                 $user
     * @param Episode              $episode
     * @param ViewingSource        $source
     * @param ViewingDatePrecision $precision
     * @param Carbon|null          $completedAt
     * @param int                  $times
     *
     * @return void
     * @throws Throwable
     */
    public function addViewings(User $user, Episode $episode, ViewingSource $source, ViewingDatePrecision $precision, ?Carbon $completedAt = null, int $times = 1): void
    {
        $times = max(1, $times);
        $batchID = $times > 1 ? (string) Str::ulid() : null;
        $attributes = $this->completedAttributes($source, $completedAt ?? now(), $precision, $batchID);

        DB::transaction(function () use ($user, $episode, $attributes, $times) {
            $this->insert($user, collect([$episode->id]), $attributes, $times);

            $user->bumpStateVersion();
            $this->evaluateAchievements($user);
        });
    }

    /**
     * Removes a single viewing.
     *
     * @param User               $user
     * @param UserWatchedEpisode $viewing
     *
     * @return void
     * @throws Throwable
     */
    public function removeViewing(User $user, UserWatchedEpisode $viewing): void
    {
        DB::transaction(function () use ($user, $viewing) {
            $user->userWatchedEpisodes()
                ->whereKey($viewing->id)
                ->delete();

            $user->bumpStateVersion();
        });
    }

    /**
     * Changes the date of a single viewing.
     *
     * @param User                 $user
     * @param UserWatchedEpisode   $viewing
     * @param ViewingDatePrecision $precision
     * @param Carbon|null          $completedAt
     *
     * @return void
     * @throws Throwable
     */
    public function updateViewing(User $user, UserWatchedEpisode $viewing, ViewingDatePrecision $precision, ?Carbon $completedAt = null): void
    {
        DB::transaction(function () use ($user, $viewing, $precision, $completedAt) {
            $user->userWatchedEpisodes()
                ->whereKey($viewing->id)
                ->update([
                    'completed_at' => $completedAt ?? $viewing->completed_at,
                    'date_precision' => $precision->value,
                    'updated_at' => now(),
                ]);

            $user->bumpStateVersion();
        });
    }

    /**
     * Returns the number of completed viewings of each of the given episodes.
     *
     * @param User             $user
     * @param Collection|array $episodeIDs
     *
     * @return Collection
     */
    public function counts(User $user, Collection|array $episodeIDs): Collection
    {
        return $user->userWatchedEpisodes()
            ->completed()
            ->whereIn('episode_id', $this->normalize($episodeIDs))
            ->groupBy('episode_id')
            ->selectRaw('episode_id, COUNT(*) as viewings_count')
            ->pluck('viewings_count', 'episode_id')
            ->map(fn ($count) => (int) $count);
    }

    /**
     * Returns the number of the user's earliest watched episode of the season.
     *
     * @param User     $user
     * @param int|null $seasonID
     *
     * @return int|null
     */
    public function firstWatchedNumber(User $user, ?int $seasonID): ?int
    {
        if ($seasonID === null) {
            return null;
        }

        $number = $this->seasonViewingsQuery($user)
            ->where('season_episodes.season_id', '=', $seasonID)
            ->min('season_episodes.number');

        return $number === null ? null : (int) $number;
    }

    /**
     * Returns the number of the user's earliest unwatched episode of the season.
     *
     * @param User     $user
     * @param int|null $seasonID
     *
     * @return int|null
     */
    public function firstUnwatchedNumber(User $user, ?int $seasonID): ?int
    {
        if ($seasonID === null) {
            return null;
        }

        $number = Episode::withoutGlobalScopes()
            ->where('season_id', '=', $seasonID)
            ->whereNotExists(function ($query) use ($user) {
                $query->selectRaw('1')
                    ->from(UserWatchedEpisode::TABLE_NAME)
                    ->whereColumn(UserWatchedEpisode::TABLE_NAME . '.episode_id', '=', Episode::TABLE_NAME . '.id')
                    ->where(UserWatchedEpisode::TABLE_NAME . '.user_id', '=', $user->id)
                    ->whereNotNull(UserWatchedEpisode::TABLE_NAME . '.completed_at');
            })
            ->min('number');

        return $number === null ? null : (int) $number;
    }

    /**
     * Returns the query of the user's completed viewings joined to their episodes.
     *
     * @param User $user
     *
     * @return Builder
     */
    protected function seasonViewingsQuery(User $user): Builder
    {
        return Episode::withoutGlobalScopes()
            ->from(Episode::TABLE_NAME, 'season_episodes')
            ->join(UserWatchedEpisode::TABLE_NAME . ' as season_viewings', 'season_viewings.episode_id', '=', 'season_episodes.id')
            ->where('season_viewings.user_id', '=', $user->id)
            ->whereNotNull('season_viewings.completed_at');
    }

    /**
     * Returns the IDs of the season's episodes up to the given one.
     *
     * @param Episode $episode
     *
     * @return Collection
     */
    public function episodeIDsThrough(Episode $episode): Collection
    {
        return Episode::withoutGlobalScopes()
            ->where('season_id', '=', $episode->season_id)
            ->where('number', '<=', $episode->number)
            ->pluck('id');
    }

    /**
     * Restores the recently removed viewings of the given episodes.
     *
     * @param User       $user
     * @param Collection $episodeIDs
     *
     * @return Collection
     */
    protected function restore(User $user, Collection $episodeIDs): Collection
    {
        $keys = $episodeIDs->mapWithKeys(fn (int $episodeID) => [$this->restoreKey($user, $episodeID) => $episodeID]);
        $snapshots = collect(Cache::many($keys->keys()->all()))->filter();

        if ($snapshots->isEmpty()) {
            return collect();
        }

        Cache::deleteMultiple($snapshots->keys()->all());

        foreach ($snapshots->flatten(1)->chunk(self::INSERT_CHUNK_SIZE) as $rows) {
            UserWatchedEpisode::insert($rows->values()->all());
        }

        return $snapshots->keys()->map(fn (string $key) => $keys->get($key))->values();
    }

    /**
     * Inserts completed viewings for the given episodes.
     *
     * @param User        $user
     * @param Collection  $episodeIDs
     * @param array       $attributes
     * @param int         $times
     * @param Carbon|null $createdAt
     *
     * @return void
     */
    protected function insert(User $user, Collection $episodeIDs, array $attributes, int $times, ?Carbon $createdAt = null): void
    {
        $timestamp = $createdAt ?? now();
        $rows = $episodeIDs->flatMap(function (int $episodeID) use ($user, $attributes, $times, $timestamp) {
            return array_fill(0, $times, array_merge($attributes, [
                'user_id' => $user->id,
                'episode_id' => $episodeID,
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ]));
        });

        foreach ($rows->chunk(self::INSERT_CHUNK_SIZE) as $chunk) {
            UserWatchedEpisode::insert($chunk->values()->all());
        }
    }

    /**
     * Returns the raw attributes of a completed viewing.
     *
     * @param ViewingSource        $source
     * @param Carbon               $completedAt
     * @param ViewingDatePrecision $precision
     * @param string|null          $batchID
     *
     * @return array
     */
    protected function completedAttributes(ViewingSource $source, Carbon $completedAt, ViewingDatePrecision $precision, ?string $batchID): array
    {
        return [
            'state' => WatchState::Completed,
            'progress' => 100,
            'position' => null,
            'completed_at' => $completedAt,
            'date_precision' => $precision->value,
            'source' => $source->value,
            'batch_id' => $batchID,
        ];
    }

    /**
     * Returns the cache key holding an episode's removed viewings.
     *
     * @param User $user
     * @param int  $episodeID
     *
     * @return string
     */
    protected function restoreKey(User $user, int $episodeID): string
    {
        return 'episode-viewings-restore:' . $user->id . ':' . $episodeID;
    }

    /**
     * Grants any watch-history achievement the user now qualifies for.
     *
     * @param User $user
     *
     * @return void
     */
    protected function evaluateAchievements(User $user): void
    {
        DB::afterCommit(fn () => app(AchievementService::class)->evaluate($user));
    }

    /**
     * Returns the given episode IDs as unique integers.
     *
     * @param Collection|array $episodeIDs
     *
     * @return Collection
     */
    protected function normalize(Collection|array $episodeIDs): Collection
    {
        return collect($episodeIDs)
            ->map(fn ($episodeID) => (int) $episodeID)
            ->unique()
            ->values();
    }
}
