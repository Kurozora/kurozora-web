<?php

namespace App\Services;

use App\Enums\UserLibraryKind;
use App\Enums\UserLibraryStatus;
use App\Enums\ViewingSource;
use App\Jobs\EvaluateAchievementsJob;
use App\Models\Anime;
use App\Models\Episode;
use App\Models\MediaRating;
use App\Models\Season;
use App\Models\User;
use App\Models\UserFavorite;
use App\Models\UserLibrary;
use App\Models\UserReminder;
use App\Models\UserWatchedEpisode;
use App\Support\LibraryEdits;
use App\Traits\Model\Remindable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection as BaseCollection;
use Illuminate\Support\Facades\DB;

class LibraryService
{
    /**
     * The number of rows written at once.
     *
     * @var int CHUNK_SIZE
     */
    const int CHUNK_SIZE = 500;

    /**
     * The number of times a deadlocked change is tried.
     *
     * @var int MAXIMUM_ATTEMPTS
     */
    const int MAXIMUM_ATTEMPTS = 3;

    /**
     * The service recording the viewings of episodes.
     *
     * @var EpisodeViewingService $episodeViewingService
     */
    protected EpisodeViewingService $episodeViewingService;

    /**
     * Create a new service instance.
     *
     * @param EpisodeViewingService $episodeViewingService
     */
    public function __construct(EpisodeViewingService $episodeViewingService)
    {
        $this->episodeViewingService = $episodeViewingService;
    }

    /**
     * Returns the titles with the given slugs that are in a user's library.
     *
     * @param User     $user
     * @param int      $kind
     * @param string[] $slugs
     *
     * @return Collection
     */
    public function titles(User $user, int $kind, array $slugs): Collection
    {
        $modelClass = UserLibraryKind::modelClass($kind);

        return $modelClass::withoutGlobalScopes()
            ->whereIn('slug', $slugs)
            ->whereIn('id', UserLibrary::where('user_id', '=', $user->id)
                ->where('trackable_type', '=', $modelClass)
                ->select('trackable_id'))
            ->get();
    }

    /**
     * Moves titles to a status and adds the ones the user doesn't have.
     *
     * @param User              $user
     * @param Collection        $models
     * @param UserLibraryStatus $status
     * @param Carbon|null       $editedAt
     *
     * @return void
     */
    public function move(User $user, Collection $models, UserLibraryStatus $status, ?Carbon $editedAt = null): void
    {
        $this->change($user, function () use ($user, $models, $status, $editedAt) {
            $movedModels = $this->editable($user, $models, 'status', $editedAt);

            if ($movedModels->isEmpty()) {
                return;
            }

            $previousStatuses = $this->entries($user, $movedModels)->map->status;
            $this->writeStatus($user, $movedModels, $status, $editedAt);

            if (!in_array(Remindable::class, class_uses_recursive($movedModels->first()))) {
                return;
            }

            if (UserLibraryStatus::enablesRemindersByDefault($status->value)) {
                $addedModels = $movedModels->whereNotIn('id', $previousStatuses->keys());
                $user->remind($this->editable($user, $addedModels, UserReminder::TABLE_NAME, $editedAt), $editedAt);
            } else {
                // A title already in a muted list keeps its reminder.
                $mutedModels = $movedModels->filter(fn (Model $model) => UserLibraryStatus::enablesRemindersByDefault($previousStatuses->get($model->id) ?? UserLibraryStatus::Planning));
                $user->unremind($this->editable($user, $mutedModels, UserReminder::TABLE_NAME, $editedAt), $editedAt);
            }
        });

        EvaluateAchievementsJob::dispatch($user)->afterCommit();
    }

    /**
     * Removes titles from a user's library.
     *
     * @param User        $user
     * @param Collection  $models
     * @param Carbon|null $editedAt
     *
     * @return void
     */
    public function remove(User $user, Collection $models, ?Carbon $editedAt = null): void
    {
        $this->change($user, function () use ($user, $models, $editedAt) {
            $removedModels = $this->editable($user, $models, null, $editedAt);

            $user->untrack($removedModels, $editedAt);
            $user->unfavorite($removedModels, $editedAt);
            $user->unremind($removedModels, $editedAt);
        });
    }

    /**
     * Changes columns of the library entries of titles.
     *
     * @param User        $user
     * @param Collection  $models
     * @param array       $values
     * @param Carbon|null $editedAt
     *
     * @return void
     */
    public function update(User $user, Collection $models, array $values, ?Carbon $editedAt = null): void
    {
        $this->change($user, function () use ($user, $models, $values, $editedAt) {
            foreach ($values as $column => $value) {
                $updatedModels = $this->editable($user, $models, $column, $editedAt);

                if ($updatedModels->isEmpty()) {
                    continue;
                }

                $modelType = $updatedModels->first()->getMorphClass();
                $user->library()
                    ->where('trackable_type', '=', $modelType)
                    ->whereIn('trackable_id', $updatedModels->modelKeys())
                    ->update([$column => $value]);
                LibraryEdits::record($user->id, $modelType, $updatedModels->modelKeys(), $column, $editedAt);
            }
        });
    }

    /**
     * Favorites or unfavorites models.
     *
     * @param User        $user
     * @param Collection  $models
     * @param bool        $isFavorited
     * @param Carbon|null $editedAt
     *
     * @return void
     */
    public function setFavorited(User $user, Collection $models, bool $isFavorited, ?Carbon $editedAt = null): void
    {
        $this->change($user, function () use ($user, $models, $isFavorited, $editedAt) {
            $favoritedModels = $this->editable($user, $models, UserFavorite::TABLE_NAME, $editedAt);

            if ($isFavorited) {
                $user->favorite($favoritedModels, $editedAt);
            } else {
                $user->unfavorite($favoritedModels, $editedAt);
            }
        });
    }

    /**
     * Turns the reminders of titles on or off.
     *
     * @param User        $user
     * @param Collection  $models
     * @param bool        $isReminded
     * @param Carbon|null $editedAt
     *
     * @return void
     */
    public function setReminded(User $user, Collection $models, bool $isReminded, ?Carbon $editedAt = null): void
    {
        $this->change($user, function () use ($user, $models, $isReminded, $editedAt) {
            $remindedModels = $this->editable($user, $models, UserReminder::TABLE_NAME, $editedAt);

            if ($isReminded) {
                $user->remind($remindedModels, $editedAt);
            } else {
                $user->unremind($remindedModels, $editedAt);
            }
        });
    }

    /**
     * Rates a title.
     *
     * @param User        $user
     * @param Model       $model
     * @param array       $attributes
     * @param Carbon|null $editedAt
     *
     * @return MediaRating|null
     */
    public function rate(User $user, Model $model, array $attributes, ?Carbon $editedAt = null): ?MediaRating
    {
        return $this->change($user, function () use ($user, $model, $attributes, $editedAt) {
            if ($this->editable($user, new Collection([$model]), MediaRating::TABLE_NAME, $editedAt)->isEmpty()) {
                return $user->mediaRatingOf($model);
            }

            return $user->rateMediaModel($model, $attributes, $editedAt);
        });
    }

    /**
     * Removes the rating of a title.
     *
     * @param User        $user
     * @param Model       $model
     * @param Carbon|null $editedAt
     *
     * @return MediaRating|null
     */
    public function removeRating(User $user, Model $model, ?Carbon $editedAt = null): ?MediaRating
    {
        return $this->change($user, function () use ($user, $model, $editedAt) {
            if ($this->editable($user, new Collection([$model]), MediaRating::TABLE_NAME, $editedAt)->isEmpty()) {
                return null;
            }

            return $user->removeMediaRating($model, $editedAt);
        });
    }

    /**
     * Marks episodes as watched and adds their anime to the library.
     *
     * @param User                 $user
     * @param BaseCollection|array $episodeIDs
     * @param Carbon|null          $editedAt
     *
     * @return void
     */
    public function watch(User $user, BaseCollection|array $episodeIDs, ?Carbon $editedAt = null): void
    {
        $this->change($user, function () use ($user, $episodeIDs, $editedAt) {
            $animeIDs = $this->animeIDs($episodeIDs);
            $anime = Anime::withoutGlobalScopes()
                ->whereIn('id', $animeIDs->unique())
                ->get();

            if ($editedAt !== null) {
                $removedIDs = $this->newerEntries($user, $anime, UserLibrary::REMOVAL, $editedAt)
                    ->filter(fn (UserLibrary $entry) => $entry->trashed())
                    ->pluck('trackable_id');
                $animeIDs = $animeIDs->diff($removedIDs);
                $anime = $anime->except($removedIDs->all());
            }

            $anime->each(fn (Anime $anime) => $this->track($user, $anime, $editedAt, $editedAt));
            $this->episodeViewingService->markWatched($user, $animeIDs->keys(), ViewingSource::Manual(), editedAt: $editedAt);
        });
    }

    /**
     * Adds an anime the user started watching to the library.
     *
     * @param User                 $user
     * @param Anime                $anime
     * @param CarbonInterface|null $startedAt
     * @param Carbon|null          $editedAt
     *
     * @return UserLibrary
     */
    public function track(User $user, Anime $anime, ?CarbonInterface $startedAt = null, ?Carbon $editedAt = null): UserLibrary
    {
        $models = new Collection([$anime]);
        $entry = $this->entries($user, $models)->first();

        if ($entry === null) {
            $this->change($user, fn () => $this->writeStatus($user, $models, UserLibraryStatus::InProgress(), $editedAt, $startedAt));

            return $this->entries($user, $models)->first();
        }

        if ($entry->started_at === null) {
            $entry->started_at = $startedAt ?? now();
            $entry->save();
        }

        return $entry;
    }

    /**
     * Writes a title brought in from elsewhere to a user's library.
     *
     * @param User  $user
     * @param Model $model
     * @param array $values
     *
     * @return void
     */
    public function import(User $user, Model $model, array $values): void
    {
        UserLibrary::withTrashed()->updateOrCreate([
            'user_id' => $user->id,
            'trackable_type' => $model->getMorphClass(),
            'trackable_id' => $model->getKey(),
        ], $values + ['deleted_at' => null]);

        $editedValues = array_keys(Arr::except($values, ['started_at', 'ended_at', 'created_at']));
        LibraryEdits::record($user->id, $model->getMorphClass(), [$model->getKey()], $editedValues);
    }

    /**
     * Removes every title of a library kind with its favorites, reminders and ratings.
     *
     * @param User     $user
     * @param int|null $kind
     *
     * @return void
     */
    public function clear(User $user, ?int $kind = null): void
    {
        $this->change($user, function () use ($user, $kind) {
            $user->clearLibrary($kind);
            $user->clearFavorites($kind);
            $user->clearReminders($kind);
            $user->clearRatings($kind);
        });
    }

    /**
     * Runs a change to a user's library as one step.
     *
     * @param User     $user
     * @param callable $write
     *
     * @return mixed
     */
    private function change(User $user, callable $write): mixed
    {
        return DB::transaction(function () use ($user, $write) {
            // Locks the user row before the inserts reference it.
            $user->bumpStateVersion();

            return $write();
        }, self::MAXIMUM_ATTEMPTS);
    }

    /**
     * Returns the titles without a newer edit of the given value.
     *
     * @param User        $user
     * @param Collection  $models
     * @param string|null $value
     * @param Carbon|null $editedAt
     *
     * @return Collection
     */
    private function editable(User $user, Collection $models, ?string $value, ?Carbon $editedAt): Collection
    {
        if ($editedAt === null || $models->isEmpty()) {
            return $models;
        }

        return $models->except($this->newerEntries($user, $models, $value, $editedAt)->pluck('trackable_id')->all());
    }

    /**
     * Returns the library entries with a newer edit of the given value.
     *
     * @param User        $user
     * @param Collection  $models
     * @param string|null $value
     * @param Carbon      $editedAt
     *
     * @return Collection
     */
    private function newerEntries(User $user, Collection $models, ?string $value, Carbon $editedAt): Collection
    {
        if ($models->isEmpty()) {
            return new Collection;
        }

        $deadline = LibraryEdits::deadline($editedAt);
        $watchedIDs = $value === null ? $this->animeIDsWatchedAfter($user, $models, $deadline) : collect();
        $entries = UserLibrary::withTrashed()
            ->where('user_id', '=', $user->id)
            ->where('trackable_type', '=', $models->first()->getMorphClass())
            ->whereIn('trackable_id', $models->modelKeys())
            ->get()
            ->filter(fn (UserLibrary $entry) => $entry->wasEditedAfter($deadline, $value) || $watchedIDs->contains($entry->trackable_id));

        // The device that sent the old change gets the newer value again.
        UserLibrary::withTrashed()
            ->whereKey($entries->modelKeys())
            ->update(['updated_at' => now()->format('Y-m-d H:i:s.u')]);

        return $entries;
    }

    /**
     * Returns the IDs of the anime with episodes watched after the given moment.
     *
     * @param User       $user
     * @param Collection $models
     * @param Carbon     $moment
     *
     * @return BaseCollection
     */
    private function animeIDsWatchedAfter(User $user, Collection $models, Carbon $moment): BaseCollection
    {
        if (!$models->first() instanceof Anime) {
            return collect();
        }

        return UserWatchedEpisode::join(Episode::TABLE_NAME, Episode::TABLE_NAME . '.id', '=', UserWatchedEpisode::TABLE_NAME . '.episode_id')
            ->join(Season::TABLE_NAME, Season::TABLE_NAME . '.id', '=', Episode::TABLE_NAME . '.season_id')
            ->where(UserWatchedEpisode::TABLE_NAME . '.user_id', '=', $user->id)
            ->where(UserWatchedEpisode::TABLE_NAME . '.updated_at', '>', $moment)
            ->whereIn(Season::TABLE_NAME . '.anime_id', $models->modelKeys())
            ->distinct()
            ->pluck(Season::TABLE_NAME . '.anime_id');
    }

    /**
     * Returns the IDs of the anime of the given episodes keyed by episode.
     *
     * @param BaseCollection|array $episodeIDs
     *
     * @return BaseCollection
     */
    private function animeIDs(BaseCollection|array $episodeIDs): BaseCollection
    {
        return Episode::withoutGlobalScopes()
            ->join(Season::TABLE_NAME, Season::TABLE_NAME . '.id', '=', Episode::TABLE_NAME . '.season_id')
            ->whereIn(Episode::TABLE_NAME . '.id', $episodeIDs)
            ->pluck(Season::TABLE_NAME . '.anime_id', Episode::TABLE_NAME . '.id');
    }

    /**
     * Writes the status of titles together with its dates.
     *
     * @param User                 $user
     * @param Collection           $models
     * @param UserLibraryStatus    $status
     * @param Carbon|null          $editedAt
     * @param CarbonInterface|null $startedAt
     *
     * @return void
     */
    private function writeStatus(User $user, Collection $models, UserLibraryStatus $status, ?Carbon $editedAt = null, ?CarbonInterface $startedAt = null): void
    {
        $modelType = $models->first()->getMorphClass();
        $entries = $this->entries($user, $models);
        $now = now()->format('Y-m-d H:i:s.u');

        $records = $models->map(function (Model $model) use ($user, $entries, $modelType, $status, $startedAt, $now) {
            $entry = $entries->get($model->id) ?? new UserLibrary(['started_at' => $startedAt]);
            $entry->updateStatus($status->value);

            return [
                'user_id' => $user->id,
                'trackable_type' => $modelType,
                'trackable_id' => $model->id,
                'status' => $status->value,
                'started_at' => $entry->started_at,
                'ended_at' => $entry->ended_at,
                'deleted_at' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        });

        foreach ($records->chunk(self::CHUNK_SIZE) as $chunk) {
            // Clearing `deleted_at` restores a removed title.
            UserLibrary::upsert(
                $chunk->values()->all(),
                ['user_id', 'trackable_type', 'trackable_id'],
                ['status', 'started_at', 'ended_at', 'deleted_at', 'updated_at']
            );
        }

        LibraryEdits::record($user->id, $modelType, $models->modelKeys(), 'status', $editedAt);

        // A bulk write skips the model events that update the search index.
        DB::afterCommit(fn () => $this->entries($user, $models)
            ->load('trackable.translations')
            ->values()
            ->searchable());
    }

    /**
     * Returns the library entries of titles keyed by title.
     *
     * @param User       $user
     * @param Collection $models
     *
     * @return Collection
     */
    private function entries(User $user, Collection $models): Collection
    {
        return $user->library()
            ->where('trackable_type', '=', $models->first()->getMorphClass())
            ->whereIn('trackable_id', $models->modelKeys())
            ->get()
            ->keyBy('trackable_id');
    }
}
