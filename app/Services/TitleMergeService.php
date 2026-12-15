<?php

namespace App\Services;

use App\Enums\ContributionKind;
use App\Enums\ContributionStatus;
use App\Enums\StaffActionKind;
use App\Enums\StaffLimit;
use App\Enums\UserLibraryStatus;
use App\Models\Anime;
use App\Models\Contribution;
use App\Models\Episode;
use App\Models\MediaRating;
use App\Models\PreviousSlug;
use App\Models\Season;
use App\Models\StaffAction;
use App\Models\TitleMerge;
use App\Models\User;
use App\Models\UserFavorite;
use App\Models\UserLibrary;
use App\Models\UserNote;
use App\Models\UserReminder;
use App\Models\UserWatchedEpisode;
use App\Observers\ContributionObserver;
use App\Support\OwnerAlert;
use App\Support\StaffRateLimit;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphPivot;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class TitleMergeService
{
    /**
     * The external IDs that move to the title that stays when it has none.
     *
     * @var string[]
     */
    const array EXTERNAL_ID_COLUMNS = ['mal_id', 'anidb_id', 'anilist_id', 'animeplanet_id', 'animeplanet_slug', 'anisearch_id', 'filler_id', 'imdb_id', 'kitsu_id', 'livechart_id', 'notify_id', 'syoboi_id', 'trakt_id', 'tvdb_id'];

    /**
     * The library statuses from furthest along to least.
     *
     * @var int[]
     */
    const array LIBRARY_STATUS_RANKING = [
        UserLibraryStatus::Completed,
        UserLibraryStatus::InProgress,
        UserLibraryStatus::OnHold,
        UserLibraryStatus::Planning,
        UserLibraryStatus::Interested,
        UserLibraryStatus::Dropped,
        UserLibraryStatus::Ignored,
    ];

    /**
     * The library columns the kept entry takes from the other entry when it has none.
     *
     * @var string[]
     */
    const array LIBRARY_FILLED_COLUMNS = ['started_at', 'ended_at', 'tags', 'priority', 'storage', 'storage_amount', 'rewatch_value'];

    /**
     * The number of missing episodes a refusal names.
     *
     * @var int
     */
    const int MISSING_EPISODES_NAMED = 5;

    /**
     * The merge waiting to apply to the duplicate.
     *
     * @param Anime $duplicate
     *
     * @return TitleMerge|null
     */
    public function pendingMerge(Anime $duplicate): ?TitleMerge
    {
        return TitleMerge::where('model_type', '=', $duplicate->getMorphClass())
            ->where('duplicate_id', '=', $duplicate->id)
            ->whereNull('applied_at')
            ->whereRelation('contribution', 'status', '=', ContributionStatus::Pending)
            ->with('contribution.user:id,username')
            ->latest('id')
            ->first();
    }

    /**
     * What merging the duplicate into the title that stays would do.
     *
     * @param Anime $duplicate
     * @param Anime $keeper
     *
     * @return array The blockers, the operations, the people affected by kind, and the duplicate's library count.
     */
    public function plan(Anime $duplicate, Anime $keeper): array
    {
        $blockers = [];

        if ($duplicate->is($keeper)) {
            $blockers[] = __('A title can’t be merged into itself.');
        }

        if ($duplicate->trashed() || $keeper->trashed()) {
            $blockers[] = __('Deleted titles can’t be merged.');
        }

        if (app(ContributionService::class)->pendingDelete($keeper) !== null || $this->pendingMerge($keeper) !== null) {
            $blockers[] = __('The title that stays is waiting to be deleted or merged.');
        }

        [$watchOperations, $watchCount, $missingEpisodes] = $this->watchOperations($duplicate, $keeper);

        if (!empty($missingEpisodes)) {
            $blockers[] = trans_choice('{1} :title has no :episodes, which someone watched on the duplicate.|[2,*] :title is missing :count episodes people watched on the duplicate, such as :episodes.', count($missingEpisodes), [
                'title' => $keeper->title,
                'episodes' => implode(', ', array_slice($missingEpisodes, 0, self::MISSING_EPISODES_NAMED)),
            ]);
        }

        [$libraryOperations, $libraryCount] = $this->rankedOperations(UserLibrary::class, 'trackable', $duplicate, $keeper, fn (Model $duplicateRow, Model $keeperRow) => $this->isLibraryEntryFurther($duplicateRow, $keeperRow), fn (Model $winner, Model $loser) => $this->libraryFills($winner, $loser));
        [$ratingOperations, $ratingCount] = $this->rankedOperations(MediaRating::class, 'model', $duplicate, $keeper, fn (Model $duplicateRow, Model $keeperRow) => $this->isRatingPreferred($duplicateRow, $keeperRow));
        [$favoriteOperations, $favoriteCount] = $this->movedOperations(UserFavorite::class, 'favorable', $duplicate, $keeper);
        [$reminderOperations, $reminderCount] = $this->movedOperations(UserReminder::class, 'remindable', $duplicate, $keeper);
        [$noteOperations, $noteCount] = $this->movedOperations(UserNote::class, 'noteable', $duplicate, $keeper);
        $externalIDs = collect(self::EXTERNAL_ID_COLUMNS)
            ->filter(fn (string $column) => filled($duplicate->getRawOriginal($column)) && blank($keeper->getRawOriginal($column)))
            ->mapWithKeys(fn (string $column) => [$column => $duplicate->getRawOriginal($column)])
            ->all();

        return [
            'blockers' => $blockers,
            'operations' => [
                ...$libraryOperations,
                ...$ratingOperations,
                ...$favoriteOperations,
                ...$reminderOperations,
                ...$noteOperations,
                ...$watchOperations,
                ...$this->externalIDOperations($duplicate, $keeper, $externalIDs),
                ...$this->slugOperations($duplicate, $keeper),
            ],
            'externalIDs' => $externalIDs,
            'counts' => [
                'libraries' => $libraryCount,
                'ratings' => $ratingCount,
                'favorites' => $favoriteCount,
                'reminders' => $reminderCount,
                'notes' => $noteCount,
                'watches' => $watchCount,
            ],
            'libraryCount' => $libraryCount,
        ];
    }

    /**
     * Merge the duplicate into the title that stays once the delay passes, or at once when the owner asks.
     *
     * @param Anime  $duplicate
     * @param Anime  $keeper
     * @param User   $staffMember
     * @param string $note
     *
     * @return TitleMerge
     * @throws AuthorizationException
     */
    public function scheduleMerge(Anime $duplicate, Anime $keeper, User $staffMember, string $note): TitleMerge
    {
        $this->ensureMayMerge($staffMember);

        if ($this->pendingMerge($duplicate) !== null || app(ContributionService::class)->pendingDelete($duplicate) !== null) {
            throw new ConflictHttpException(__('This title is already waiting to be deleted or merged.'));
        }

        $plan = $this->plan($duplicate, $keeper);

        if (!empty($plan['blockers'])) {
            throw new ConflictHttpException($plan['blockers'][0]);
        }

        StaffRateLimit::hit($staffMember, StaffLimit::DeletesAndRestores);

        $isOwner = $staffMember->isSuperAdmin();
        $needsOwner = !$isOwner && $plan['libraryCount'] > ContributionService::DELETE_OWNER_LIBRARY_LIMIT;

        return DB::transaction(function () use ($duplicate, $keeper, $staffMember, $note, $plan, $isOwner, $needsOwner) {
            $contribution = Contribution::create([
                'user_id' => $staffMember->id,
                'model_type' => $duplicate->getMorphClass(),
                'model_id' => $duplicate->id,
                'kind' => ContributionKind::Merge,
                'status' => ContributionStatus::Pending,
                'note' => $note,
                'takes_effect_at' => $isOwner || $needsOwner ? null : now()->addHours(ContributionService::DELETE_DELAY_HOURS),
            ]);
            $merge = TitleMerge::create([
                'contribution_id' => $contribution->id,
                'model_type' => $duplicate->getMorphClass(),
                'duplicate_id' => $duplicate->id,
                'keeper_id' => $keeper->id,
            ]);

            if ($isOwner) {
                $this->applyMerge($merge, $staffMember);

                return $merge->refresh();
            }

            StaffAction::record(StaffActionKind::ScheduleMerge, $duplicate, $staffMember, [
                'contribution_id' => $contribution->id,
                'keeper_id' => $keeper->id,
                'libraries' => $plan['libraryCount'],
            ]);
            OwnerAlert::send($needsOwner ? 'A merge waits for your approval.' : 'A merge is scheduled.', [
                'duplicate' => $duplicate->original_title . ' (ID: ' . $duplicate->id . ')',
                'keeper' => $keeper->original_title . ' (ID: ' . $keeper->id . ')',
                'by' => $staffMember->username,
                'libraries' => $plan['libraryCount'],
                'takes effect' => $contribution->takes_effect_at?->toIso8601String() ?? 'once you approve it',
                'note' => $note,
            ]);

            return $merge;
        });
    }

    /**
     * Apply a merge that waits for the owner.
     *
     * @param TitleMerge $merge
     * @param User       $owner
     *
     * @return void
     * @throws AuthorizationException
     */
    public function approveMerge(TitleMerge $merge, User $owner): void
    {
        if (!$owner->isSuperAdmin()) {
            throw new AuthorizationException(__('Only the owner can approve a merge.'));
        }

        $this->applyMerge($merge, $owner);
    }

    /**
     * Withdraw a waiting merge, or reject it as the owner.
     *
     * @param TitleMerge $merge
     * @param User       $staffMember
     *
     * @return void
     * @throws AuthorizationException
     */
    public function cancelMerge(TitleMerge $merge, User $staffMember): void
    {
        $isRequester = $merge->contribution->user_id === $staffMember->id;

        if (!$staffMember->isSuperAdmin() && !($isRequester && $staffMember->can('administer'))) {
            throw new AuthorizationException(__('Only the owner or the staff member who asked can cancel a merge.'));
        }

        DB::transaction(function () use ($merge, $staffMember, $isRequester) {
            $contribution = Contribution::lockForUpdate()->findOrFail($merge->contribution_id);

            if ($contribution->status->isNot(ContributionStatus::Pending)) {
                throw new ConflictHttpException(__('This merge no longer waits.'));
            }

            $contribution->update(['status' => $isRequester ? ContributionStatus::Withdrawn : ContributionStatus::Rejected]);
            $duplicate = $merge->duplicate();

            if ($duplicate !== null) {
                StaffAction::record(StaffActionKind::CancelMerge, $duplicate, $staffMember, ['contribution_id' => $contribution->id]);
            }

            if (!$staffMember->isSuperAdmin()) {
                OwnerAlert::send('A scheduled merge was withdrawn.', [
                    'duplicate' => (string) $merge->duplicate_id,
                    'by' => $staffMember->username,
                ]);
            }
        });
    }

    /**
     * Apply every waiting merge whose delay has passed.
     *
     * @return int The number of merges applied.
     */
    public function applyDueMerges(): int
    {
        $dueMerges = TitleMerge::whereNull('applied_at')
            ->whereHas('contribution', fn ($query) => $query->where('status', '=', ContributionStatus::Pending)
                ->where('takes_effect_at', '<=', now()))
            ->get();

        return $dueMerges->filter(function (TitleMerge $merge) {
            try {
                return $this->applyMerge($merge, null);
            } catch (ConflictHttpException) {
                return false;
            }
        })->count();
    }

    /**
     * Put a merged title back with everything the merge moved.
     *
     * @param TitleMerge $merge
     * @param User       $staffMember
     * @param string     $note
     *
     * @return void
     * @throws AuthorizationException
     */
    public function undoMerge(TitleMerge $merge, User $staffMember, string $note): void
    {
        $this->ensureMayMerge($staffMember);

        if ($merge->applied_at === null || $merge->undone_at !== null) {
            throw new ConflictHttpException(__('This merge can’t be undone.'));
        }

        StaffRateLimit::hit($staffMember, StaffLimit::DeletesAndRestores);

        DB::transaction(function () use ($merge, $staffMember, $note) {
            $merge = TitleMerge::lockForUpdate()->findOrFail($merge->id);
            $duplicate = Anime::withoutGlobalScopes()->lockForUpdate()->findOrFail($merge->duplicate_id);

            ContributionObserver::withoutRecording(function () use ($duplicate, $merge) {
                if ($duplicate->trashed()) {
                    $duplicate->restore();
                }

                foreach (array_reverse($merge->moves ?? []) as $operation) {
                    $this->reverse($operation);
                }
            });

            $merge->update(['undone_at' => now()]);
            $contribution = Contribution::create([
                'user_id' => $staffMember->id,
                'model_type' => $duplicate->getMorphClass(),
                'model_id' => $duplicate->id,
                'kind' => ContributionKind::Restore,
                'status' => ContributionStatus::Applied,
                'note' => $note,
            ]);
            StaffAction::record(StaffActionKind::UndoMerge, $duplicate, $staffMember, [
                'contribution_id' => $contribution->id,
                'merge_id' => $merge->id,
            ]);

            if (!$staffMember->isSuperAdmin()) {
                OwnerAlert::send('A merge was undone.', [
                    'duplicate' => $duplicate->original_title . ' (ID: ' . $duplicate->id . ')',
                    'by' => $staffMember->username,
                    'note' => $note,
                ]);
            }
        });
    }

    /**
     * Move the duplicate's people and IDs to the title that stays and delete the duplicate.
     *
     * @param TitleMerge $merge
     * @param User|null  $approvedBy
     *
     * @return bool Whether the merge applied.
     */
    private function applyMerge(TitleMerge $merge, ?User $approvedBy): bool
    {
        return DB::transaction(function () use ($merge, $approvedBy) {
            $merge = TitleMerge::lockForUpdate()->findOrFail($merge->id);
            $contribution = Contribution::lockForUpdate()->findOrFail($merge->contribution_id);

            if ($merge->applied_at !== null || $contribution->status->isNot(ContributionStatus::Pending)) {
                throw new ConflictHttpException(__('This merge no longer waits.'));
            }

            $duplicate = Anime::withoutGlobalScopes()->lockForUpdate()->find($merge->duplicate_id);
            $keeper = Anime::withoutGlobalScopes()->lockForUpdate()->find($merge->keeper_id);
            $blockers = $duplicate === null || $keeper === null ? [__('A title in the merge no longer exists.')] : [];
            $plan = empty($blockers) ? $this->plan($duplicate, $keeper) : null;
            $blockers = [...$blockers, ...($plan['blockers'] ?? [])];

            if (!empty($blockers)) {
                $contribution->update(['status' => ContributionStatus::Expired]);
                OwnerAlert::send('A scheduled merge couldn’t apply.', [
                    'duplicate' => (string) $merge->duplicate_id,
                    'keeper' => (string) $merge->keeper_id,
                    'reason' => $blockers[0],
                ]);

                return false;
            }

            $executed = ContributionObserver::withoutRecording(function () use ($plan, $duplicate) {
                $executed = $this->execute($plan['operations']);
                $duplicate->delete();

                return $executed;
            });

            $merge->update(['moves' => $executed, 'applied_at' => now()]);
            $contribution->update(['status' => ContributionStatus::Applied, 'takes_effect_at' => now()]);
            app(ContributionService::class)
                ->recordApplied($keeper, collect($plan['externalIDs'])->map(fn (mixed $value) => [null, $value])->all(), $approvedBy ?? $contribution->user, ContributionKind::Merge)
                ?->update(['note' => $contribution->note]);
            StaffAction::record(StaffActionKind::MergeTitle, $duplicate, $approvedBy ?? $contribution->user_id, [
                'contribution_id' => $contribution->id,
                'keeper_id' => $keeper->id,
                'counts' => $plan['counts'],
            ]);

            return true;
        });
    }

    /**
     * The operations that move a kind of row and keep the better one where a person has both.
     *
     * @param string        $modelClass
     * @param string        $morphName
     * @param Anime         $duplicate
     * @param Anime         $keeper
     * @param callable      $isDuplicateBetter
     * @param callable|null $fills
     *
     * @return array The operations and the number of people affected.
     */
    private function rankedOperations(string $modelClass, string $morphName, Anime $duplicate, Anime $keeper, callable $isDuplicateBetter, ?callable $fills = null): array
    {
        $idColumn = $morphName . '_id';
        $rows = $this->rowsOf($modelClass, $morphName, $duplicate, $keeper);
        $keeperRows = $rows->where($idColumn, '=', $keeper->id)->keyBy('user_id');
        $operations = [];
        $count = 0;

        foreach ($rows->where($idColumn, '=', $duplicate->id) as $duplicateRow) {
            if ($duplicateRow->getRawOriginal('deleted_at') !== null) {
                continue;
            }

            $count++;
            $keeperRow = $keeperRows->get($duplicateRow->user_id);

            if ($keeperRow === null) {
                $operations[] = $this->operation($duplicateRow, [$idColumn => $keeper->id]);
                continue;
            }

            $isKeeperRowRemoved = $keeperRow->getRawOriginal('deleted_at') !== null;
            $isDuplicateWinning = $isKeeperRowRemoved || $isDuplicateBetter($duplicateRow, $keeperRow);
            [$winner, $loser] = $isDuplicateWinning ? [$duplicateRow, $keeperRow] : [$keeperRow, $duplicateRow];

            if ($isDuplicateWinning) {
                $operations[] = $this->operation($keeperRow, [$idColumn => 0], true);
                $operations[] = $this->operation($duplicateRow, [$idColumn => $keeper->id]);
                $operations[] = $this->operation($keeperRow, [$idColumn => $duplicate->id], false, [$idColumn => 0]);
            }

            $filledValues = $fills === null || $isKeeperRowRemoved ? [] : $fills($winner, $loser);

            if (!empty($filledValues)) {
                $operations[] = $this->operation($winner, $filledValues);
            }
        }

        return [$operations, $count];
    }

    /**
     * The operations that move a kind of row and leave the duplicate's where a person has both.
     *
     * @param string $modelClass
     * @param string $morphName
     * @param Anime  $duplicate
     * @param Anime  $keeper
     *
     * @return array The operations and the number of people affected.
     */
    private function movedOperations(string $modelClass, string $morphName, Anime $duplicate, Anime $keeper): array
    {
        $idColumn = $morphName . '_id';
        $rows = $this->rowsOf($modelClass, $morphName, $duplicate, $keeper);
        $keeperUserIDs = $rows->where($idColumn, '=', $keeper->id)->pluck('user_id')->flip();
        $duplicateRows = $rows->where($idColumn, '=', $duplicate->id);

        return [
            $duplicateRows
                ->reject(fn (Model $row) => $keeperUserIDs->has($row->user_id))
                ->map(fn (Model $row) => $this->operation($row, [$idColumn => $keeper->id]))
                ->values()
                ->all(),
            $duplicateRows->count(),
        ];
    }

    /**
     * The operations that move watched episodes to the same episode of the title that stays.
     *
     * @param Anime $duplicate
     * @param Anime $keeper
     *
     * @return array The operations, the number of watches, and the episodes the title that stays lacks.
     */
    private function watchOperations(Anime $duplicate, Anime $keeper): array
    {
        $duplicateEpisodes = $this->episodesOf($duplicate)->keyBy('id');
        $keeperEpisodeIDs = $this->episodesOf($keeper)
            ->mapWithKeys(fn (object $episode) => [$episode->season_number . ':' . $episode->number => $episode->id]);
        $watches = UserWatchedEpisode::whereIn('episode_id', $duplicateEpisodes->keys())->get();
        $keeperWatches = UserWatchedEpisode::whereIn('episode_id', $keeperEpisodeIDs->values())
            ->whereIn('user_id', $watches->pluck('user_id')->unique())
            ->get()
            ->keyBy(fn (UserWatchedEpisode $watch) => $watch->user_id . ':' . $watch->episode_id);
        $operations = [];
        $missingEpisodes = [];

        foreach ($watches as $watch) {
            $episode = $duplicateEpisodes->get($watch->episode_id);
            $targetEpisodeID = $keeperEpisodeIDs->get($episode->season_number . ':' . $episode->number);

            if ($targetEpisodeID === null) {
                $missingEpisodes[] = __('season :x episode :y', ['x' => $episode->season_number, 'y' => $episode->number]);
                continue;
            }

            $keeperWatch = $keeperWatches->get($watch->user_id . ':' . $targetEpisodeID);

            if ($keeperWatch === null) {
                $operations[] = $this->operation($watch, ['episode_id' => $targetEpisodeID]);
                continue;
            }

            $combinedValues = [];

            if ((int) $watch->getRawOriginal('rewatch_count') > (int) $keeperWatch->getRawOriginal('rewatch_count')) {
                $combinedValues['rewatch_count'] = (int) $watch->getRawOriginal('rewatch_count');
            }

            foreach (['started_at', 'completed_at'] as $column) {
                if ($keeperWatch->getRawOriginal($column) === null && $watch->getRawOriginal($column) !== null) {
                    $combinedValues[$column] = $watch->getRawOriginal($column);
                }
            }

            if (!empty($combinedValues)) {
                $operations[] = $this->operation($keeperWatch, $combinedValues);
            }
        }

        return [$operations, $watches->count(), array_values(array_unique($missingEpisodes))];
    }

    /**
     * The operations that move the external IDs to the title that stays.
     *
     * @param Anime $duplicate
     * @param Anime $keeper
     * @param array $externalIDs
     *
     * @return array
     */
    private function externalIDOperations(Anime $duplicate, Anime $keeper, array $externalIDs): array
    {
        if (empty($externalIDs)) {
            return [];
        }

        return [
            $this->operation($duplicate, array_fill_keys(array_keys($externalIDs), null)),
            $this->operation($keeper, $externalIDs),
        ];
    }

    /**
     * The operations that send the duplicate's addresses to the title that stays.
     *
     * @param Anime $duplicate
     * @param Anime $keeper
     *
     * @return array
     */
    private function slugOperations(Anime $duplicate, Anime $keeper): array
    {
        $morphClass = $keeper->getMorphClass();
        $previousSlugs = PreviousSlug::where('model_type', '=', $morphClass)
            ->where(fn ($query) => $query->where('model_id', '=', $duplicate->id)->orWhere('slug', '=', $duplicate->slug))
            ->get();
        $operations = $previousSlugs
            ->map(fn (PreviousSlug $previousSlug) => $this->operation($previousSlug, ['model_id' => $keeper->id]))
            ->values()
            ->all();

        if (!$previousSlugs->contains('slug', $duplicate->slug)) {
            $operations[] = [
                'model' => PreviousSlug::class,
                'create' => ['model_type' => $morphClass, 'model_id' => $keeper->id, 'slug' => $duplicate->slug],
            ];
        }

        return $operations;
    }

    /**
     * Whether the duplicate's library entry is further along than the kept title's.
     *
     * @param Model $duplicateRow
     * @param Model $keeperRow
     *
     * @return bool
     */
    private function isLibraryEntryFurther(Model $duplicateRow, Model $keeperRow): bool
    {
        $rank = fn (Model $row) => array_search((int) $row->getRawOriginal('status'), self::LIBRARY_STATUS_RANKING, true);

        return $rank($duplicateRow) !== false && ($rank($keeperRow) === false || $rank($duplicateRow) < $rank($keeperRow));
    }

    /**
     * The values the kept library entry takes from the other entry.
     *
     * @param Model $winner
     * @param Model $loser
     *
     * @return array
     */
    private function libraryFills(Model $winner, Model $loser): array
    {
        $filledValues = collect(self::LIBRARY_FILLED_COLUMNS)
            ->filter(fn (string $column) => blank($winner->getRawOriginal($column)) && filled($loser->getRawOriginal($column)))
            ->mapWithKeys(fn (string $column) => [$column => $loser->getRawOriginal($column)])
            ->all();

        if ((int) $loser->getRawOriginal('rewatch_count') > (int) $winner->getRawOriginal('rewatch_count')) {
            $filledValues['rewatch_count'] = (int) $loser->getRawOriginal('rewatch_count');
        }

        return $filledValues;
    }

    /**
     * Whether the duplicate's rating survives over the kept title's.
     *
     * @param Model $duplicateRow
     * @param Model $keeperRow
     *
     * @return bool
     */
    private function isRatingPreferred(Model $duplicateRow, Model $keeperRow): bool
    {
        $isDuplicateReviewed = filled($duplicateRow->getRawOriginal('description'));
        $isKeeperReviewed = filled($keeperRow->getRawOriginal('description'));

        if ($isDuplicateReviewed !== $isKeeperReviewed) {
            return $isDuplicateReviewed;
        }

        return (string) $duplicateRow->getRawOriginal('updated_at') > (string) $keeperRow->getRawOriginal('updated_at');
    }

    /**
     * One kind of row of both titles.
     *
     * @param string $modelClass
     * @param string $morphName
     * @param Anime  $duplicate
     * @param Anime  $keeper
     *
     * @return Collection
     */
    private function rowsOf(string $modelClass, string $morphName, Anime $duplicate, Anime $keeper): Collection
    {
        return $modelClass::withoutGlobalScopes()
            ->where($morphName . '_type', '=', $duplicate->getMorphClass())
            ->whereIn($morphName . '_id', [$duplicate->id, $keeper->id])
            ->get();
    }

    /**
     * The live episodes of a title with their season numbers.
     *
     * @param Anime $anime
     *
     * @return Collection
     */
    private function episodesOf(Anime $anime): Collection
    {
        return DB::table(Episode::TABLE_NAME)
            ->join(Season::TABLE_NAME, Season::TABLE_NAME . '.id', '=', Episode::TABLE_NAME . '.season_id')
            ->where(Season::TABLE_NAME . '.anime_id', '=', $anime->id)
            ->whereNull(Season::TABLE_NAME . '.deleted_at')
            ->whereNull(Episode::TABLE_NAME . '.deleted_at')
            ->get([Episode::TABLE_NAME . '.id', Episode::TABLE_NAME . '.number', Season::TABLE_NAME . '.number as season_number']);
    }

    /**
     * An operation that changes a row's values.
     *
     * @param Model      $row
     * @param array      $newValues
     * @param bool       $isTemporary Whether it's the middle step of a swap.
     * @param array|null $oldValues
     *
     * @return array
     */
    private function operation(Model $row, array $newValues, bool $isTemporary = false, ?array $oldValues = null): array
    {
        return [
            'model' => $row::class,
            'id' => $row->getKey(),
            'old' => $oldValues ?? array_intersect_key($row->getRawOriginal(), $newValues),
            'new' => $newValues,
            'isTemporary' => $isTemporary,
        ];
    }

    /**
     * Run the operations and return them with the IDs of the rows they created.
     *
     * @param array $operations
     *
     * @return array
     */
    private function execute(array $operations): array
    {
        $executed = [];

        foreach ($operations as $operation) {
            $modelClass = $operation['model'];

            if (isset($operation['create'])) {
                $executed[] = $operation + ['id' => $modelClass::create($operation['create'])->getKey()];
                continue;
            }

            $this->persist($modelClass::withoutGlobalScopes()->findOrFail($operation['id']), $operation['new'], $operation['isTemporary']);
            $executed[] = $operation;
        }

        return $executed;
    }

    /**
     * Save new values on a row.
     *
     * @param Model $row
     * @param array $values
     * @param bool  $isQuiet
     *
     * @return void
     */
    private function persist(Model $row, array $values, bool $isQuiet): void
    {
        if ($row instanceof MorphPivot) {
            $row->newQueryWithoutScopes()->whereKey($row->getKey())->update($values);
            User::find($row->getAttribute('user_id'))?->bumpStateVersion();
            return;
        }

        $row->forceFill($values);
        $isQuiet ? $row->saveQuietly() : $row->save();
    }

    /**
     * Undo one operation of a merge.
     *
     * @param array $operation
     *
     * @return void
     */
    private function reverse(array $operation): void
    {
        $modelClass = $operation['model'];
        $row = $modelClass::withoutGlobalScopes()->find($operation['id']);

        if ($row === null) {
            return;
        }

        if (isset($operation['create'])) {
            $row->delete();
            return;
        }

        $restoredTitleIDs = array_filter($operation['old'], fn (string $column) => str_ends_with($column, '_id'), ARRAY_FILTER_USE_KEY);
        $this->persist($row, $operation['old'], in_array(0, $restoredTitleIDs, true));
    }

    /**
     * Make sure the staff member may merge titles.
     *
     * @param User $staffMember
     *
     * @return void
     * @throws AuthorizationException
     */
    private function ensureMayMerge(User $staffMember): void
    {
        if (!$staffMember->can('administer')) {
            throw new AuthorizationException(__('You can’t do this.'));
        }
    }
}
