<?php

namespace App\Services;

use App\Enums\UserLibraryKind;
use App\Enums\UserLibraryStatus;
use App\Jobs\EvaluateAchievementsJob;
use App\Models\User;
use App\Models\UserLibrary;
use App\Support\UserLibraryTouch;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class LibraryBatchService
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
     * The titles with the given slugs that are in a user's library.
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
            ->with(['genres', 'media', 'mediaStat', 'translation'])
            ->whereIn('slug', $slugs)
            ->whereIn('id', UserLibrary::where('user_id', '=', $user->id)
                ->where('trackable_type', '=', $modelClass)
                ->select('trackable_id'))
            ->get();
    }

    /**
     * Adds titles to a user's library.
     *
     * @param User              $user
     * @param Collection        $models
     * @param UserLibraryStatus $status
     *
     * @return void
     */
    public function add(User $user, Collection $models, UserLibraryStatus $status): void
    {
        if ($models->isEmpty()) {
            return;
        }

        $user->withSingleStateBump(fn () => DB::transaction(function () use ($user, $models, $status) {
            $user->track($models, $status);

            if (UserLibraryStatus::enablesRemindersByDefault($status->value)) {
                $user->remind($models);
            }
        }, self::MAXIMUM_ATTEMPTS));
    }

    /**
     * Moves titles in a user's library to a status.
     *
     * @param User              $user
     * @param Collection        $models
     * @param UserLibraryStatus $status
     *
     * @return void
     */
    public function move(User $user, Collection $models, UserLibraryStatus $status): void
    {
        if ($models->isEmpty()) {
            return;
        }

        $modelType = $models->first()->getMorphClass();
        $userLibraries = $this->entries($user, $models);
        $now = now()->format('Y-m-d H:i:s.u');

        // A title already in a muted list keeps its reminder.
        $mutedModels = $models->filter(function ($model) use ($userLibraries) {
            $previousStatus = $userLibraries->get($model->id)?->status;

            return $previousStatus !== null && UserLibraryStatus::enablesRemindersByDefault($previousStatus);
        });

        $records = $userLibraries->map(function (UserLibrary $userLibrary) use ($user, $modelType, $status, $now) {
            $userLibrary->updateStatus($status->value);
            $userLibrary->status = $status->value;

            return [
                'user_id' => $user->id,
                'trackable_type' => $modelType,
                'trackable_id' => $userLibrary->trackable_id,
                'status' => $status->value,
                'started_at' => $userLibrary->started_at,
                'ended_at' => $userLibrary->ended_at,
                'updated_at' => $now,
            ];
        })->values();

        DB::transaction(function () use ($user, $records, $mutedModels, $status) {
            foreach ($records->chunk(self::CHUNK_SIZE) as $chunk) {
                UserLibrary::upsert(
                    $chunk->values()->all(),
                    ['user_id', 'trackable_type', 'trackable_id'],
                    ['status', 'started_at', 'ended_at', 'updated_at']
                );
            }

            if (!UserLibraryStatus::enablesRemindersByDefault($status->value)) {
                $user->unremind($mutedModels);
            }

            $user->bumpStateVersion();
        }, self::MAXIMUM_ATTEMPTS);

        EvaluateAchievementsJob::dispatch($user);

        $modelsByKey = $models->loadMissing('translations')->keyBy('id');
        $userLibraries->each(fn (UserLibrary $userLibrary) => $userLibrary->setRelation('trackable', $modelsByKey->get($userLibrary->trackable_id)));
        $userLibraries->values()->searchable();
    }

    /**
     * Removes titles from a user's library.
     *
     * @param User       $user
     * @param Collection $models
     *
     * @return void
     */
    public function remove(User $user, Collection $models): void
    {
        DB::transaction(function () use ($user, $models) {
            $user->untrack($models);
            $user->unfavorite($models);
            $user->unremind($models);
            $user->bumpStateVersion();
        }, self::MAXIMUM_ATTEMPTS);
    }

    /**
     * Favorites or unfavorites titles.
     *
     * @param User       $user
     * @param Collection $models
     * @param bool       $isFavorited
     *
     * @return void
     */
    public function setFavorited(User $user, Collection $models, bool $isFavorited): void
    {
        DB::transaction(function () use ($user, $models, $isFavorited) {
            if ($isFavorited) {
                $user->favorite($models);
            } else {
                $user->unfavorite($models);
            }

            $user->bumpStateVersion();
        }, self::MAXIMUM_ATTEMPTS);
    }

    /**
     * Turns the reminders of titles on or off.
     *
     * @param User       $user
     * @param Collection $models
     * @param bool       $isReminded
     *
     * @return void
     */
    public function setReminded(User $user, Collection $models, bool $isReminded): void
    {
        DB::transaction(function () use ($user, $models, $isReminded) {
            if ($isReminded) {
                $user->remind($models);
            } else {
                $user->unremind($models);
            }

            $user->bumpStateVersion();
        }, self::MAXIMUM_ATTEMPTS);
    }

    /**
     * Hides titles in a user's library from the public or shows them again.
     *
     * @param User       $user
     * @param Collection $models
     * @param bool       $isHidden
     *
     * @return void
     */
    public function setHidden(User $user, Collection $models, bool $isHidden): void
    {
        if ($models->isEmpty()) {
            return;
        }

        DB::transaction(function () use ($user, $models, $isHidden) {
            $user->library()
                ->where('trackable_type', '=', $models->first()->getMorphClass())
                ->whereIn('trackable_id', $models->modelKeys())
                ->update([
                    'is_hidden' => $isHidden,
                    'updated_at' => now()->format('Y-m-d H:i:s.u'),
                ]);

            $user->bumpStateVersion();
        }, self::MAXIMUM_ATTEMPTS);
    }

    /**
     * Rates titles in a user's library and returns why a title can't be rated.
     *
     * @param User       $user
     * @param Collection $models
     * @param float      $rating
     *
     * @return string|null
     */
    public function rate(User $user, Collection $models, float $rating): ?string
    {
        foreach ($models as $model) {
            $restriction = $model->ratingRestrictionFor($user);

            if ($restriction !== null) {
                return $restriction;
            }

            DB::transaction(function () use ($user, $model, $rating) {
                $user->mediaRatings()->updateOrCreate([
                    'model_id' => $model->id,
                    'model_type' => $model->getMorphClass(),
                ], [
                    'rating' => $rating,
                ]);

                UserLibraryTouch::touch($user->id, $model->getMorphClass(), $model->id);
            }, self::MAXIMUM_ATTEMPTS);
        }

        return null;
    }

    /**
     * The library entries of titles keyed by the title.
     *
     * @param User       $user
     * @param Collection $models
     *
     * @return Collection
     */
    protected function entries(User $user, Collection $models): Collection
    {
        return $user->library()
            ->where('trackable_type', '=', $models->first()->getMorphClass())
            ->whereIn('trackable_id', $models->modelKeys())
            ->get()
            ->keyBy('trackable_id');
    }
}
