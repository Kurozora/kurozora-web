<?php

namespace App\Services;

use App\Enums\ContributionKind;
use App\Enums\ContributionStatus;
use App\Enums\MediaCollection;
use App\Enums\StaffActionKind;
use App\Enums\StaffLimit;
use App\Enums\UserLibraryStatus;
use App\Models\Anime;
use App\Models\Casting;
use App\Models\Chapter;
use App\Models\Character;
use App\Models\Comment;
use App\Models\Contribution;
use App\Models\Episode;
use App\Models\Game;
use App\Models\LiveAction;
use App\Models\Manga;
use App\Models\MediaArtist;
use App\Models\MediaCast;
use App\Models\MediaRating;
use App\Models\MediaSong;
use App\Models\MediaStaff;
use App\Models\Person;
use App\Models\PersonRelationship;
use App\Models\PreviousSlug;
use App\Models\Season;
use App\Models\Song;
use App\Models\SongLyric;
use App\Models\SongTranslation;
use App\Models\StaffAction;
use App\Models\TitleMerge;
use App\Models\User;
use App\Models\UserFavorite;
use App\Models\UserLibrary;
use App\Models\UserReadChapter;
use App\Models\UserReadVolume;
use App\Models\UserNote;
use App\Models\UserReminder;
use App\Models\UserWatchedEpisode;
use App\Models\Volume;
use App\Observers\ContributionObserver;
use App\Support\EntryPresentation;
use App\Support\OwnerAlert;
use App\Support\StaffRateLimit;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphPivot;
use Illuminate\Database\Eloquent\Relations\Relation;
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
     * The most merges followed from a merged entry to the one it ended up in.
     *
     * @var int
     */
    const int MAXIMUM_MERGE_HOPS = 5;

    /**
     * The merge waiting to apply to the duplicate.
     *
     * @param Model $duplicate
     *
     * @return TitleMerge|null
     */
    public function pendingMerge(Model $duplicate): ?TitleMerge
    {
        return TitleMerge::where('model_type', '=', $duplicate->getMorphClass())
            ->where('duplicate_id', '=', $duplicate->getKey())
            ->whereNull('applied_at')
            ->whereRelation('contribution', 'status', '=', ContributionStatus::Pending)
            ->with('contribution.user:id,username')
            ->latest('id')
            ->first();
    }

    /**
     * The applied merge that took the duplicate away.
     *
     * @param Model $duplicate
     *
     * @return TitleMerge|null
     */
    public function appliedMerge(Model $duplicate): ?TitleMerge
    {
        return TitleMerge::where('model_type', '=', $duplicate->getMorphClass())
            ->where('duplicate_id', '=', $duplicate->getKey())
            ->whereNotNull('applied_at')
            ->whereNull('undone_at')
            ->latest('id')
            ->first();
    }

    /**
     * The live entry a merged entry ended up in.
     *
     * @param Model $duplicate
     *
     * @return Model|null
     */
    public function mergedInto(Model $duplicate): ?Model
    {
        $entry = $duplicate;

        for ($hop = 0; $hop < self::MAXIMUM_MERGE_HOPS; $hop++) {
            $keeperID = TitleMerge::where('model_type', '=', $entry->getMorphClass())
                ->where('duplicate_id', '=', $entry->getKey())
                ->whereNotNull('applied_at')
                ->whereNull('undone_at')
                ->latest('id')
                ->value('keeper_id');
            $entry = $keeperID === null ? null : $duplicate->newQueryWithoutScopes()->find($keeperID);

            if ($entry === null || !method_exists($entry, 'trashed') || !$entry->trashed()) {
                return $entry;
            }
        }

        return null;
    }

    /**
     * What a merge plan moves, as people read it.
     *
     * @param array  $plan
     * @param string $kind The kind of the merged entry, from `EntryPresentation::kind()`.
     *
     * @return string[]
     */
    public static function planLines(array $plan, string $kind): array
    {
        $counts = $plan['counts'] ?? [];
        $externalIDCount = count($plan['externalIDs'] ?? []);

        return array_values(array_filter(match (true) {
            $kind === 'anime' => [
                trans_choice('{0} No library entries move.|{1} 1 library entry moves.|[2,*] :count library entries move.', $counts['libraries'] ?? 0),
                trans_choice('{0} No ratings move.|{1} 1 rating moves.|[2,*] :count ratings move.', $counts['ratings'] ?? 0),
                trans_choice('{0} No favorites, reminders or notes move.|{1} 1 favorite, reminder or note moves.|[2,*] :count favorites, reminders and notes move.', ($counts['favorites'] ?? 0) + ($counts['reminders'] ?? 0) + ($counts['notes'] ?? 0)),
                trans_choice('{0} No watched episodes move.|{1} 1 watched episode moves.|[2,*] :count watched episodes move.', $counts['watches'] ?? 0),
                $externalIDCount === 0 ? null : trans_choice('{1} 1 ID the title that stays lacks moves with it.|[2,*] :count IDs the title that stays lacks move with it.', $externalIDCount),
            ],
            in_array($kind, ['manga', 'game'], true) => [
                trans_choice('{0} No library entries move.|{1} 1 library entry moves.|[2,*] :count library entries move.', $counts['libraries'] ?? 0),
                trans_choice('{0} No ratings move.|{1} 1 rating moves.|[2,*] :count ratings move.', $counts['ratings'] ?? 0),
                trans_choice('{0} No favorites or notes move.|{1} 1 favorite or note moves.|[2,*] :count favorites and notes move.', ($counts['favorites'] ?? 0) + ($counts['notes'] ?? 0)),
                self::catalogCountLine($counts['volumes'] ?? 0, $counts['chapters'] ?? 0, 'move'),
                self::catalogCountLine($counts['deletedVolumes'] ?? 0, $counts['deletedChapters'] ?? 0, 'delete'),
                $externalIDCount === 0 ? null : trans_choice('{1} 1 ID the title that stays lacks moves with it.|[2,*] :count IDs the title that stays lacks move with it.', $externalIDCount),
            ],
            $kind === 'volume' => [
                trans_choice('{0} No chapters move.|{1} 1 chapter moves to the volume that stays.|[2,*] :count chapters move to the volume that stays.', $counts['movedChapters'] ?? 0),
            ],
            $kind === 'chapter' => [
                __('Nothing else moves. Reading positions count chapter numbers, so they stay as they are.'),
            ],
            in_array($kind, ['person', 'character'], true) => [
                $kind === 'person'
                    ? trans_choice('{0} No credits move.|{1} 1 credit moves.|[2,*] :count credits move.', $counts['credits'] ?? 0)
                    : trans_choice('{0} No appearances move.|{1} 1 appearance moves.|[2,*] :count appearances move.', $counts['credits'] ?? 0),
                trans_choice('{0} No ratings move.|{1} 1 rating moves.|[2,*] :count ratings move.', $counts['ratings'] ?? 0),
                trans_choice('{0} No notes move.|{1} 1 note moves.|[2,*] :count notes move.', $counts['notes'] ?? 0),
                $externalIDCount === 0 ? null : trans_choice('{1} 1 ID the one that stays lacks moves with it.|[2,*] :count IDs the one that stays lacks move with it.', $externalIDCount),
            ],
            $kind === 'song' => [
                trans_choice('{0} No titles move.|{1} 1 title moves.|[2,*] :count titles move.', $counts['titles'] ?? 0),
                trans_choice('{0} No artists move.|{1} 1 artist moves.|[2,*] :count artists move.', $counts['artists'] ?? 0),
                trans_choice('{0} No lyrics move.|{1} 1 set of lyrics moves.|[2,*] :count sets of lyrics move.', ($counts['lyrics'] ?? 0) + ($counts['syncedLyrics'] ?? 0)),
                trans_choice('{0} No ratings move.|{1} 1 rating moves.|[2,*] :count ratings move.', $counts['ratings'] ?? 0),
                trans_choice('{0} No notes move.|{1} 1 note moves.|[2,*] :count notes move.', $counts['notes'] ?? 0),
                $externalIDCount === 0 ? null : trans_choice('{1} 1 ID the one that stays lacks moves with it.|[2,*] :count IDs the one that stays lacks move with it.', $externalIDCount),
            ],
            default => [
                $kind === 'season' ? trans_choice('{0} No episodes move over.|{1} 1 episode moves over.|[2,*] :count episodes move over.', $counts['movedEpisodes'] ?? 0) : null,
                $kind === 'season' ? trans_choice('{0} No episodes merge.|{1} 1 episode merges into its match.|[2,*] :count episodes merge into their matches.', $counts['mergedEpisodes'] ?? 0) : null,
                trans_choice('{0} No watched episodes move.|{1} 1 watched episode moves.|[2,*] :count watched episodes move.', $counts['watches'] ?? 0),
                trans_choice('{0} No ratings move.|{1} 1 rating moves.|[2,*] :count ratings move.', $counts['ratings'] ?? 0),
                trans_choice('{0} No notes or comments move.|{1} 1 note or comment moves.|[2,*] :count notes and comments move.', ($counts['notes'] ?? 0) + ($counts['comments'] ?? 0)),
            ],
        }));
    }

    /**
     * Describes the volumes and chapters moved or deleted with a manga merge.
     *
     * @param int    $volumes
     * @param int    $chapters
     * @param string $action
     *
     * @return string|null
     */
    private static function catalogCountLine(int $volumes, int $chapters, string $action): ?string
    {
        $parts = array_values(array_filter([
            $volumes === 0 ? null : trans_choice('{1} 1 volume|[2,*] :count volumes', $volumes),
            $chapters === 0 ? null : trans_choice('{1} 1 chapter|[2,*] :count chapters', $chapters),
        ]));

        if (empty($parts)) {
            return null;
        }

        $count = $volumes + $chapters;
        $items = implode(' ' . __('and') . ' ', $parts);

        return $action === 'move'
            ? trans_choice('{1} :items moves, since the title that stays has none.|[2,*] :items move, since the title that stays has none.', $count, ['items' => $items])
            : trans_choice('{1} :items is deleted with it, since the title that stays has its own.|[2,*] :items are deleted with it, since the title that stays has its own.', $count, ['items' => $items]);
    }

    /**
     * What merging the duplicate into the one that stays would do.
     *
     * @param Model $duplicate
     * @param Model $keeper
     *
     * @return array The blockers, the operations, the people affected by kind, and how many people the duplicate holds.
     */
    public function plan(Model $duplicate, Model $keeper): array
    {
        if ($duplicate::class !== $keeper::class) {
            return $this->blockedPlan(__('Only entries of the same kind can be merged.'));
        }

        $isTitle = $duplicate instanceof Anime || $duplicate instanceof Manga || $duplicate instanceof Game || $duplicate instanceof LiveAction;
        $blockers = [];

        if ($duplicate->is($keeper)) {
            $blockers[] = $isTitle ? __('A title can’t be merged into itself.') : __('It can’t be merged into itself.');
        }

        if ($duplicate->trashed() || $keeper->trashed()) {
            $blockers[] = $isTitle ? __('Deleted titles can’t be merged.') : __('Deleted entries can’t be merged.');
        }

        if (app(ContributionService::class)->pendingDelete($keeper) !== null || $this->pendingMerge($keeper) !== null) {
            $blockers[] = $isTitle ? __('The title that stays is waiting to be deleted or merged.') : __('The one that stays is waiting to be deleted or merged.');
        }

        $plan = match (true) {
            $duplicate instanceof Season => $this->seasonPlan($duplicate, $keeper),
            $duplicate instanceof Episode => $this->episodePlan($duplicate, $keeper),
            $duplicate instanceof Volume => $this->volumePlan($duplicate, $keeper),
            $duplicate instanceof Chapter => $this->chapterPlan($duplicate, $keeper),
            $duplicate instanceof Person, $duplicate instanceof Character => $this->creditPlan($duplicate, $keeper),
            $duplicate instanceof Song => $this->songPlan($duplicate, $keeper),
            default => $this->titlePlan($duplicate, $keeper),
        };

        return ['blockers' => [...$blockers, ...$plan['blockers']]] + $plan;
    }

    /**
     * Merge the duplicate into the one that stays once the delay passes, or at once when the owner asks.
     *
     * @param Model  $duplicate
     * @param Model  $keeper
     * @param User   $staffMember
     * @param string $note
     *
     * @return TitleMerge
     * @throws AuthorizationException
     */
    public function scheduleMerge(Model $duplicate, Model $keeper, User $staffMember, string $note): TitleMerge
    {
        $this->ensureMayMerge($staffMember);

        if ($this->pendingMerge($duplicate) !== null || app(ContributionService::class)->pendingDelete($duplicate) !== null) {
            throw new ConflictHttpException($duplicate instanceof Anime || $duplicate instanceof Manga || $duplicate instanceof Game || $duplicate instanceof LiveAction ? __('This title is already waiting to be deleted or merged.') : __('This is already waiting to be deleted or merged.'));
        }

        $plan = $this->plan($duplicate, $keeper);

        if (!empty($plan['blockers'])) {
            throw new ConflictHttpException($plan['blockers'][0]);
        }

        StaffRateLimit::hit($staffMember, StaffLimit::DeletesAndRestores);

        $isOwner = $staffMember->isSuperAdmin();
        $needsOwner = !$isOwner && $plan['peopleCount'] > ContributionService::DELETE_OWNER_LIBRARY_LIMIT;

        return DB::transaction(function () use ($duplicate, $keeper, $staffMember, $note, $plan, $isOwner, $needsOwner) {
            $contribution = Contribution::create([
                'user_id' => $staffMember->id,
                'model_type' => $duplicate->getMorphClass(),
                'model_id' => $duplicate->getKey(),
                'kind' => ContributionKind::Merge,
                'status' => ContributionStatus::Pending,
                'note' => $note,
                'takes_effect_at' => $isOwner || $needsOwner ? null : now()->addHours(ContributionService::DELETE_DELAY_HOURS),
            ]);
            $merge = TitleMerge::create([
                'contribution_id' => $contribution->id,
                'model_type' => $duplicate->getMorphClass(),
                'duplicate_id' => $duplicate->getKey(),
                'keeper_id' => $keeper->getKey(),
            ]);

            if ($isOwner) {
                $this->applyMerge($merge, $staffMember);

                return $merge->refresh();
            }

            StaffAction::record(StaffActionKind::ScheduleMerge, $duplicate, $staffMember, [
                'contribution_id' => $contribution->id,
                'keeper_id' => $keeper->getKey(),
                'libraries' => $plan['peopleCount'],
            ]);
            OwnerAlert::send($needsOwner ? 'A merge waits for your approval.' : 'A merge is scheduled.', [
                'duplicate' => $this->name($duplicate),
                'keeper' => $this->name($keeper),
                'by' => $staffMember->username,
                'people' => $plan['peopleCount'],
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
                    'duplicate' => $duplicate === null ? (string) $merge->duplicate_id : $this->name($duplicate),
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
     * Put a merged entry back with everything the merge moved.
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
            $duplicate = $this->modelClass($merge)::withoutGlobalScopes()->lockForUpdate()->findOrFail($merge->duplicate_id);

            ContributionObserver::withoutRecording(function () use ($duplicate, $merge) {
                if ($duplicate->trashed()) {
                    $duplicate->restore();
                }

                foreach (array_reverse($merge->moves ?? []) as $operation) {
                    $this->reverse($operation);
                }
            });
            $this->refreshReadingSummaries($duplicate, $this->modelClass($merge)::withoutGlobalScopes()->find($merge->keeper_id));

            $merge->update(['undone_at' => now()]);
            $contribution = Contribution::create([
                'user_id' => $staffMember->id,
                'model_type' => $duplicate->getMorphClass(),
                'model_id' => $duplicate->getKey(),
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
                    'duplicate' => $this->name($duplicate),
                    'by' => $staffMember->username,
                    'note' => $note,
                ]);
            }
        });
    }

    /**
     * Move the duplicate's people and IDs to the one that stays and delete the duplicate.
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

            $modelClass = $this->modelClass($merge);
            $duplicate = $modelClass::withoutGlobalScopes()->lockForUpdate()->find($merge->duplicate_id);
            $keeper = $modelClass::withoutGlobalScopes()->lockForUpdate()->find($merge->keeper_id);
            $blockers = $duplicate === null || $keeper === null ? [__('An entry in the merge no longer exists.')] : [];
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
            $this->refreshReadingSummaries($keeper);

            $merge->update(['moves' => $executed, 'applied_at' => now()]);
            $contribution->update(['status' => ContributionStatus::Applied, 'takes_effect_at' => now()]);

            $takenValues = $plan['externalIDs'] + ($plan['filledValues'] ?? []);

            if (!empty($takenValues)) {
                app(ContributionService::class)
                    ->recordApplied($keeper, collect($takenValues)->map(fn (mixed $value) => [null, $value])->all(), $approvedBy ?? $contribution->user, ContributionKind::Merge)
                    ?->update(['note' => $contribution->note]);
            }

            StaffAction::record(StaffActionKind::MergeTitle, $duplicate, $approvedBy ?? $contribution->user_id, [
                'contribution_id' => $contribution->id,
                'keeper_id' => $keeper->getKey(),
                'counts' => $plan['counts'],
            ]);

            return true;
        });
    }

    /**
     * What merging one title into another would do.
     *
     * @param Model $duplicate
     * @param Model $keeper
     *
     * @return array
     */
    private function titlePlan(Model $duplicate, Model $keeper): array
    {
        $blockers = [];
        $entryIDs = [$duplicate->getKey(), $keeper->getKey()];
        [$watchOperations, $watchCount, $missingEpisodes] = $duplicate instanceof Anime ? $this->watchOperations($duplicate, $keeper) : [[], 0, []];

        if (!empty($missingEpisodes)) {
            $blockers[] = trans_choice('{1} :title has no :episodes, which someone watched on the duplicate.|[2,*] :title is missing :count episodes people watched on the duplicate, such as :episodes.', count($missingEpisodes), [
                'title' => $keeper->title,
                'episodes' => implode(', ', array_slice($missingEpisodes, 0, self::MISSING_EPISODES_NAMED)),
            ]);
        }

        [$readOperations, $missingChapters] = $duplicate instanceof Manga ? $this->mangaReadOperations($duplicate, $keeper) : [[], []];

        if (!empty($missingChapters)) {
            $blockers[] = trans_choice('{1} :title has no :chapters, which someone read on the duplicate.|[2,*] :title is missing :count chapters or volumes people read on the duplicate, such as :chapters.', count($missingChapters), [
                'title' => $keeper->title,
                'chapters' => implode(', ', array_slice($missingChapters, 0, self::MISSING_EPISODES_NAMED)),
            ]);
        }

        [$libraryOperations, $libraryCount] = $this->rankedOperations($this->rowsOf(UserLibrary::class, 'trackable', $duplicate, $entryIDs), 'trackable_id', $duplicate->getKey(), $keeper->getKey(), fn (Model $duplicateRow, Model $keeperRow) => $this->isLibraryEntryFurther($duplicateRow, $keeperRow), fn (Model $winner, Model $loser) => $this->libraryFills($winner, $loser));
        [$ratingOperations, $ratingCount] = $this->rankedOperations($this->rowsOf(MediaRating::class, 'model', $duplicate, $entryIDs), 'model_id', $duplicate->getKey(), $keeper->getKey(), fn (Model $duplicateRow, Model $keeperRow) => $this->isRatingPreferred($duplicateRow, $keeperRow));
        [$favoriteOperations, $favoriteCount] = $this->movedOperations($this->rowsOf(UserFavorite::class, 'favorable', $duplicate, $entryIDs), 'favorable_id', $duplicate->getKey(), $keeper->getKey());
        [$reminderOperations, $reminderCount] = $this->movedOperations($this->rowsOf(UserReminder::class, 'remindable', $duplicate, $entryIDs), 'remindable_id', $duplicate->getKey(), $keeper->getKey());
        [$noteOperations, $noteCount] = $this->movedOperations($this->rowsOf(UserNote::class, 'noteable', $duplicate, $entryIDs), 'noteable_id', $duplicate->getKey(), $keeper->getKey());
        $externalIDs = $this->missingExternalIDs($duplicate, $keeper);
        [$catalogOperations, $catalogCounts] = $duplicate instanceof Manga ? $this->catalogOperations($duplicate, $keeper) : [[], []];

        return [
            'blockers' => $blockers,
            'operations' => [
                ...$libraryOperations,
                ...$ratingOperations,
                ...$favoriteOperations,
                ...$reminderOperations,
                ...$noteOperations,
                ...$watchOperations,
                ...$readOperations,
                ...$catalogOperations,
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
                ...$catalogCounts,
            ],
            'libraryCount' => $libraryCount,
            'peopleCount' => $libraryCount,
        ];
    }

    /**
     * What merging one season into another of the same anime would do.
     *
     * @param Season $duplicate
     * @param Season $keeper
     *
     * @return array
     */
    private function seasonPlan(Season $duplicate, Season $keeper): array
    {
        if ($duplicate->anime_id !== $keeper->anime_id) {
            return $this->blockedPlan(__('Only seasons of the same anime can be merged.'));
        }

        $keeperEpisodeIDs = $this->liveEpisodes($keeper)->pluck('id', 'number');
        $pairs = [];
        $moveOperations = [];

        foreach ($this->liveEpisodes($duplicate) as $episode) {
            $keeperEpisodeID = $keeperEpisodeIDs->get($episode->number);

            if ($keeperEpisodeID === null) {
                $moveOperations[] = $this->operation($episode, ['season_id' => $keeper->id]);
                continue;
            }

            $pairs[$episode->id] = $keeperEpisodeID;
        }

        [$pairOperations, $counts] = $this->episodePairOperations($pairs);

        return [
            'blockers' => [],
            'operations' => [...$moveOperations, ...$pairOperations, ...$this->remappedLinkOperations($pairs)],
            'externalIDs' => [],
            'counts' => ['movedEpisodes' => count($moveOperations), 'mergedEpisodes' => count($pairs)] + $counts,
            'libraryCount' => 0,
            'peopleCount' => $counts['people'],
        ];
    }

    /**
     * What merging one volume into another of the same manga would do.
     *
     * @param Volume $duplicate
     * @param Volume $keeper
     *
     * @return array
     */
    private function volumePlan(Volume $duplicate, Volume $keeper): array
    {
        if ($duplicate->manga_id !== $keeper->manga_id) {
            return $this->blockedPlan(__('Only volumes of the same manga can be merged.'));
        }

        $moveOperations = Chapter::withoutGlobalScopes()
            ->where('volume_id', '=', $duplicate->id)
            ->whereNull('deleted_at')
            ->get()
            ->map(fn (Chapter $chapter) => $this->operation($chapter, ['volume_id' => $keeper->id]))
            ->all();

        return [
            'blockers' => [],
            'operations' => [...$moveOperations, ...$this->readOperations(UserReadVolume::class, 'volume_id', [$duplicate->id => $keeper->id])],
            'externalIDs' => [],
            'counts' => ['movedChapters' => count($moveOperations)],
            'libraryCount' => 0,
            'peopleCount' => 0,
        ];
    }

    /**
     * What merging one chapter into another of the same manga would do.
     *
     * The duplicate's reads move to the chapter that stays.
     *
     * @param Chapter $duplicate
     * @param Chapter $keeper
     *
     * @return array
     */
    private function chapterPlan(Chapter $duplicate, Chapter $keeper): array
    {
        if ($duplicate->manga_id !== $keeper->manga_id) {
            return $this->blockedPlan(__('Only chapters of the same manga can be merged.'));
        }

        return [
            'blockers' => [],
            'operations' => $this->readOperations(UserReadChapter::class, 'chapter_id', [$duplicate->id => $keeper->id]),
            'externalIDs' => [],
            'counts' => [],
            'libraryCount' => 0,
            'peopleCount' => 0,
        ];
    }

    /**
     * Move a manga's volumes and chapters to the one that stays when it has none of its own.
     *
     * A manga that stays with its own catalog keeps it, and the duplicate's is deleted with the duplicate.
     *
     * @param Manga $duplicate
     * @param Manga $keeper
     *
     * @return array The operations and the counts.
     */
    private function catalogOperations(Manga $duplicate, Manga $keeper): array
    {
        $liveRows = fn (string $modelClass, Manga $manga) => $modelClass::withoutGlobalScopes()
            ->where('manga_id', '=', $manga->id)
            ->whereNull('deleted_at');
        $volumes = $liveRows(Volume::class, $duplicate)->get();
        $chapters = $liveRows(Chapter::class, $duplicate)->get();

        if ($volumes->isEmpty() && $chapters->isEmpty()) {
            return [[], []];
        }

        if ($liveRows(Volume::class, $keeper)->exists() || $liveRows(Chapter::class, $keeper)->exists()) {
            return [[], ['deletedVolumes' => $volumes->count(), 'deletedChapters' => $chapters->count()]];
        }

        return [
            $volumes->concat($chapters)->map(fn (Model $row) => $this->operation($row, ['manga_id' => $keeper->id]))->all(),
            ['volumes' => $volumes->count(), 'chapters' => $chapters->count()],
        ];
    }

    /**
     * What merging one episode into another of the same anime would do.
     *
     * @param Episode $duplicate
     * @param Episode $keeper
     *
     * @return array
     */
    private function episodePlan(Episode $duplicate, Episode $keeper): array
    {
        $animeIDs = Season::withoutGlobalScopes()->whereKey([$duplicate->season_id, $keeper->season_id])->pluck('anime_id')->unique();

        if ($animeIDs->count() !== 1) {
            return $this->blockedPlan(__('Only episodes of the same anime can be merged.'));
        }

        [$pairOperations, $counts] = $this->episodePairOperations([$duplicate->id => $keeper->id]);

        return [
            'blockers' => [],
            'operations' => [...$pairOperations, ...$this->skippedLinkOperations($duplicate)],
            'externalIDs' => [],
            'counts' => $counts,
            'libraryCount' => 0,
            'peopleCount' => $counts['people'],
        ];
    }

    /**
     * What merging a person or character into the one that stays would do.
     *
     * @param Person|Character $duplicate
     * @param Person|Character $keeper
     *
     * @return array
     */
    private function creditPlan(Person|Character $duplicate, Person|Character $keeper): array
    {
        $entryIDs = [$duplicate->getKey(), $keeper->getKey()];
        $column = $duplicate instanceof Person ? 'person_id' : 'character_id';
        $partnerColumn = $duplicate instanceof Person ? 'character_id' : 'person_id';
        $hiddenAt = now()->toDateTimeString();
        $operations = [];
        $creditCount = 0;

        $moveOrHide = function (Model $row, ?Model $keeperRow, array $newValues) use ($hiddenAt, &$operations) {
            array_push($operations, ...$this->moveOrHideOperations($row, $keeperRow, $newValues, $hiddenAt));
        };

        if ($duplicate instanceof Person) {
            $staffIdentity = fn (MediaStaff $row) => $row->model_type . ':' . $row->model_id . ':' . $row->staff_role_id;
            $keeperStaff = MediaStaff::withoutGlobalScopes()->where('person_id', '=', $keeper->id)->get()->keyBy($staffIdentity);

            foreach (MediaStaff::withoutGlobalScopes()->where('person_id', '=', $duplicate->id)->whereNull('deleted_at')->get() as $row) {
                $creditCount++;
                $moveOrHide($row, $keeperStaff->get($staffIdentity($row)), ['person_id' => $keeper->id]);
            }

            foreach (PersonRelationship::where('person_id', '=', $duplicate->id)->orWhere('related_person_id', '=', $duplicate->id)->get() as $relationship) {
                $newValues = array_filter([
                    'person_id' => $relationship->person_id === $duplicate->id ? $keeper->id : null,
                    'related_person_id' => $relationship->related_person_id === $duplicate->id ? $keeper->id : null,
                ]);
                $personID = $newValues['person_id'] ?? $relationship->person_id;
                $relatedPersonID = $newValues['related_person_id'] ?? $relationship->related_person_id;
                $isTaken = $personID === $relatedPersonID || PersonRelationship::where('person_id', '=', $personID)->where('related_person_id', '=', $relatedPersonID)->where('type', '=', $relationship->getRawOriginal('type'))->exists();

                if (!$isTaken) {
                    $operations[] = $this->operation($relationship, $newValues);
                }
            }
        }

        $castingIdentity = fn (Casting $casting) => $casting->{$partnerColumn} . ':' . $casting->language_id;
        $castIdentity = fn (MediaCast $row) => $row->model_type . ':' . $row->model_id . ':' . $row->cast_role_id;
        $keeperCastings = Casting::where($column, '=', $keeper->id)->get()->keyBy($castingIdentity);

        foreach (Casting::where($column, '=', $duplicate->id)->get() as $casting) {
            $mediaCasts = MediaCast::withoutGlobalScopes()->where('casting_id', '=', $casting->id)->whereNull('deleted_at')->get();
            $creditCount += $mediaCasts->count();
            $keeperCasting = $keeperCastings->get($castingIdentity($casting));

            if ($keeperCasting === null) {
                $operations[] = $this->operation($casting, [$column => $keeper->id]);
                continue;
            }

            $keeperCasts = MediaCast::withoutGlobalScopes()->where('casting_id', '=', $keeperCasting->id)->get()->keyBy($castIdentity);

            foreach ($mediaCasts as $mediaCast) {
                $moveOrHide($mediaCast, $keeperCasts->get($castIdentity($mediaCast)), ['casting_id' => $keeperCasting->id]);
            }

            $artistIdentity = fn (MediaArtist $row) => $row->model_type . ':' . $row->model_id;
            $keeperArtists = MediaArtist::withoutGlobalScopes()->where('casting_id', '=', $keeperCasting->id)->get()->keyBy($artistIdentity);

            foreach (MediaArtist::withoutGlobalScopes()->where('casting_id', '=', $casting->id)->whereNull('deleted_at')->get() as $mediaArtist) {
                $creditCount++;
                $moveOrHide($mediaArtist, $keeperArtists->get($artistIdentity($mediaArtist)), ['casting_id' => $keeperCasting->id]);
            }
        }

        [$ratingOperations, $ratingCount] = $this->rankedOperations($this->rowsOf(MediaRating::class, 'model', $duplicate, $entryIDs), 'model_id', $duplicate->getKey(), $keeper->getKey(), fn (Model $duplicateRow, Model $keeperRow) => $this->isRatingPreferred($duplicateRow, $keeperRow));
        [$noteOperations, $noteCount] = $this->movedOperations($this->rowsOf(UserNote::class, 'noteable', $duplicate, $entryIDs), 'noteable_id', $duplicate->getKey(), $keeper->getKey());
        $externalIDs = $this->missingExternalIDs($duplicate, $keeper);

        return [
            'blockers' => [],
            'operations' => [
                ...$operations,
                ...$ratingOperations,
                ...$noteOperations,
                ...$this->externalIDOperations($duplicate, $keeper, $externalIDs),
                ...$this->slugOperations($duplicate, $keeper),
            ],
            'externalIDs' => $externalIDs,
            'counts' => [
                'credits' => $creditCount,
                'ratings' => $ratingCount,
                'notes' => $noteCount,
            ],
            'libraryCount' => 0,
            'peopleCount' => $ratingCount + $noteCount,
        ];
    }

    /**
     * What merging one song into another would do.
     *
     * @param Song $duplicate
     * @param Song $keeper
     *
     * @return array
     */
    private function songPlan(Song $duplicate, Song $keeper): array
    {
        $entryIDs = [$duplicate->id, $keeper->id];
        $hiddenAt = now()->toDateTimeString();
        $operations = [];

        $titleIdentity = fn (MediaSong $row) => $row->model_type . ':' . $row->model_id . ':' . $row->getRawOriginal('type');
        $titleRows = MediaSong::withoutGlobalScopes()->whereIn('song_id', $entryIDs)->get();
        $keeperTitles = $titleRows->where('song_id', '=', $keeper->id)->keyBy($titleIdentity);
        $duplicateTitles = $titleRows->where('song_id', '=', $duplicate->id)->filter(fn (MediaSong $row) => $row->getRawOriginal('deleted_at') === null);

        foreach ($duplicateTitles as $row) {
            $keeperRow = $keeperTitles->get($titleIdentity($row));
            array_push($operations, ...$this->moveOrHideOperations($row, $keeperRow, ['song_id' => $keeper->id], $hiddenAt));

            if ($keeperRow !== null && blank($keeperRow->getRawOriginal('episodes')) && filled($row->getRawOriginal('episodes'))) {
                $operations[] = $this->operation($keeperRow, ['episodes' => $row->getRawOriginal('episodes')]);
            }
        }

        $artistRows = MediaArtist::withoutGlobalScopes()->where('model_type', '=', $keeper->getMorphClass())->whereIn('model_id', $entryIDs)->get();
        $keeperArtists = $artistRows->where('model_id', '=', $keeper->id)->keyBy('casting_id');
        $duplicateArtists = $artistRows->where('model_id', '=', $duplicate->id)->filter(fn (MediaArtist $row) => $row->getRawOriginal('deleted_at') === null);

        foreach ($duplicateArtists as $row) {
            array_push($operations, ...$this->moveOrHideOperations($row, $keeperArtists->get($row->casting_id), ['model_id' => $keeper->id], $hiddenAt));
        }

        $syncedLyrics = SongLyric::where('song_id', '=', $duplicate->id)->get();
        $isKeeperSynced = SongLyric::where('song_id', '=', $keeper->id)->exists();
        $syncedLyricsCount = $isKeeperSynced ? 0 : $syncedLyrics->count();

        if (!$isKeeperSynced) {
            foreach ($syncedLyrics as $syncedLyric) {
                $operations[] = $this->operation($syncedLyric, ['song_id' => $keeper->id]);
            }
        }

        $lyricsCount = 0;
        $keeperTranslations = SongTranslation::withoutGlobalScopes()->where('song_id', '=', $keeper->id)->get()->keyBy('locale');

        foreach (SongTranslation::where('song_id', '=', $duplicate->id)->get() as $translation) {
            $keeperTranslation = $keeperTranslations->get($translation->locale);

            if ($keeperTranslation === null) {
                $operations[] = $this->operation($translation, ['song_id' => $keeper->id]);
                $lyricsCount += filled($translation->getRawOriginal('lyrics')) ? 1 : 0;
                continue;
            }

            if ($keeperTranslation->getRawOriginal('deleted_at') !== null) {
                continue;
            }

            $translationFills = $this->blankColumnFills($translation, $keeperTranslation, ['title', 'lyrics']);
            $lyricsCount += isset($translationFills['lyrics']) ? 1 : 0;

            if (!empty($translationFills)) {
                $operations[] = $this->operation($keeperTranslation, $translationFills);
            }
        }

        $filledValues = $this->blankColumnFills($duplicate, $keeper, ['artist', 'original_lyrics', 'copyright']);
        $lyricsCount += isset($filledValues['original_lyrics']) ? 1 : 0;

        if (!$keeper->media()->where('collection_name', '=', MediaCollection::Artwork)->exists()) {
            foreach ($duplicate->media()->where('collection_name', '=', MediaCollection::Artwork)->get() as $artwork) {
                $operations[] = $this->operation($artwork, ['model_id' => $keeper->id]);
            }
        }

        [$ratingOperations, $ratingCount] = $this->rankedOperations($this->rowsOf(MediaRating::class, 'model', $duplicate, $entryIDs), 'model_id', $duplicate->id, $keeper->id, fn (Model $duplicateRow, Model $keeperRow) => $this->isRatingPreferred($duplicateRow, $keeperRow));
        [$noteOperations, $noteCount] = $this->movedOperations($this->rowsOf(UserNote::class, 'noteable', $duplicate, $entryIDs), 'noteable_id', $duplicate->id, $keeper->id);
        $externalIDs = $this->missingExternalIDs($duplicate, $keeper);

        return [
            'blockers' => [],
            'operations' => [
                ...$operations,
                ...$ratingOperations,
                ...$noteOperations,
                ...$this->externalIDOperations($duplicate, $keeper, $externalIDs),
                ...(empty($filledValues) ? [] : [$this->operation($keeper, $filledValues)]),
            ],
            'externalIDs' => $externalIDs,
            'filledValues' => $filledValues,
            'counts' => [
                'titles' => $duplicateTitles->count(),
                'artists' => $duplicateArtists->count(),
                'lyrics' => $lyricsCount,
                'syncedLyrics' => $syncedLyricsCount,
                'ratings' => $ratingCount,
                'notes' => $noteCount,
            ],
            'libraryCount' => 0,
            'peopleCount' => $ratingCount + $noteCount,
        ];
    }

    /**
     * The operations that move a row to the entry that stays, or hide it when that entry has its match.
     *
     * @param Model      $row
     * @param Model|null $keeperRow
     * @param array      $newValues
     * @param string     $hiddenAt
     *
     * @return array
     */
    private function moveOrHideOperations(Model $row, ?Model $keeperRow, array $newValues, string $hiddenAt): array
    {
        if ($keeperRow === null) {
            return [$this->operation($row, $newValues)];
        }

        return [
            ...($keeperRow->getRawOriginal('deleted_at') === null ? [] : [$this->operation($keeperRow, ['deleted_at' => null])]),
            $this->operation($row, ['deleted_at' => $hiddenAt]),
        ];
    }

    /**
     * The values of the columns the target lacks and the source has.
     *
     * @param Model    $source
     * @param Model    $target
     * @param string[] $columns
     *
     * @return array
     */
    private function blankColumnFills(Model $source, Model $target, array $columns): array
    {
        return collect($columns)
            ->filter(fn (string $column) => blank($target->getRawOriginal($column)) && filled($source->getRawOriginal($column)))
            ->mapWithKeys(fn (string $column) => [$column => $source->getRawOriginal($column)])
            ->all();
    }

    /**
     * The IDs on other services the duplicate has and the one that stays lacks.
     *
     * @param Model $duplicate
     * @param Model $keeper
     *
     * @return array
     */
    private function missingExternalIDs(Model $duplicate, Model $keeper): array
    {
        $columns = match (true) {
            $duplicate instanceof Game => ['igdb_id', 'igdb_slug', 'vndb_id'],
            $duplicate instanceof LiveAction => ['imdb_id', 'tmdb_movie_id', 'tmdb_tv_id', 'wikidata_id'],
            $duplicate instanceof Person => ['mal_id', 'anidb_id', 'anison_id', 'bgmtv_id', 'discogs_id', 'egs_id', 'imdb_id', 'mbrainz_id', 'mobygames_id', 'vgmdb_id', 'vndb_id', 'wikidata_id'],
            $duplicate instanceof Character => ['mal_id', 'vndb_id'],
            $duplicate instanceof Song => ['amazon_id', 'am_id', 'deezer_id', 'mal_id', 'spotify_id', 'youtube_id'],
            default => self::EXTERNAL_ID_COLUMNS,
        };

        return $this->blankColumnFills($duplicate, $keeper, $columns);
    }

    /**
     * A plan that refuses the merge.
     *
     * @param string $blocker
     *
     * @return array
     */
    private function blockedPlan(string $blocker): array
    {
        return ['blockers' => [$blocker], 'operations' => [], 'externalIDs' => [], 'counts' => [], 'libraryCount' => 0, 'peopleCount' => 0];
    }

    /**
     * The operations that move each duplicate episode's people to the episode it merges into.
     *
     * @param array $pairs The ID of the episode that stays by the ID of its duplicate.
     *
     * @return array The operations and the people affected by kind.
     */
    private function episodePairOperations(array $pairs): array
    {
        $counts = ['ratings' => 0, 'notes' => 0, 'comments' => 0, 'watches' => 0, 'people' => 0];

        if (empty($pairs)) {
            return [[], $counts];
        }

        $episodeIDs = array_values(array_unique([...array_keys($pairs), ...array_values($pairs)]));
        $episode = new Episode;
        $ratings = $this->rowsOf(MediaRating::class, 'model', $episode, $episodeIDs);
        $notes = $this->rowsOf(UserNote::class, 'noteable', $episode, $episodeIDs);
        $comments = $this->rowsOf(Comment::class, 'commentable', $episode, array_keys($pairs));
        $watches = UserWatchedEpisode::whereIn('episode_id', $episodeIDs)->get();
        $operations = [];
        $people = [];

        foreach ($pairs as $duplicateID => $keeperID) {
            [$ratingOperations, $ratingCount] = $this->rankedOperations($ratings, 'model_id', $duplicateID, $keeperID, fn (Model $duplicateRow, Model $keeperRow) => $this->isRatingPreferred($duplicateRow, $keeperRow));
            [$noteOperations, $noteCount] = $this->movedOperations($notes, 'noteable_id', $duplicateID, $keeperID);
            $duplicateComments = $comments->where('commentable_id', '=', $duplicateID)->whereNull('deleted_at');
            $keeperWatches = $watches->where('episode_id', '=', $keeperID)->keyBy('user_id');
            $duplicateWatches = $watches->where('episode_id', '=', $duplicateID);

            array_push($operations, ...$ratingOperations, ...$noteOperations);

            foreach ($duplicateComments as $comment) {
                $operations[] = $this->operation($comment, ['commentable_id' => $keeperID]);
            }

            foreach ($duplicateWatches as $watch) {
                array_push($operations, ...$this->watchOperation($watch, $keeperID, $keeperWatches->get($watch->user_id)));
                $people[$watch->user_id] = true;
            }

            $counts['ratings'] += $ratingCount;
            $counts['notes'] += $noteCount;
            $counts['comments'] += $duplicateComments->count();
            $counts['watches'] += $duplicateWatches->count();
        }

        $counts['people'] = count($people);

        return [$operations, $counts];
    }

    /**
     * The operations that take the duplicate episode out of the previous and next episode links.
     *
     * @param Episode $duplicate
     *
     * @return array
     */
    private function skippedLinkOperations(Episode $duplicate): array
    {
        $operations = [];

        foreach (['next_episode_id', 'previous_episode_id'] as $column) {
            $replacementID = $duplicate->getRawOriginal($column);

            foreach (Episode::withoutGlobalScopes()->where($column, '=', $duplicate->id)->whereKeyNot($duplicate->id)->get() as $linkedEpisode) {
                $operations[] = $this->operation($linkedEpisode, [$column => (int) $replacementID === $linkedEpisode->id ? null : $replacementID]);
            }
        }

        return $operations;
    }

    /**
     * The operations that point links to merged episodes at the episodes they merge into.
     *
     * @param array $pairs The ID of the episode that stays by the ID of its duplicate.
     *
     * @return array
     */
    private function remappedLinkOperations(array $pairs): array
    {
        if (empty($pairs)) {
            return [];
        }

        $operations = [];
        $linkedEpisodes = Episode::withoutGlobalScopes()
            ->where(fn ($query) => $query->whereIn('next_episode_id', array_keys($pairs))->orWhereIn('previous_episode_id', array_keys($pairs)))
            ->whereKeyNot(array_keys($pairs))
            ->get();

        foreach ($linkedEpisodes as $linkedEpisode) {
            $newValues = [];

            foreach (['next_episode_id', 'previous_episode_id'] as $column) {
                $linkedID = $linkedEpisode->getRawOriginal($column);

                if ($linkedID !== null && array_key_exists($linkedID, $pairs)) {
                    $newValues[$column] = $pairs[$linkedID] === $linkedEpisode->id ? null : $pairs[$linkedID];
                }
            }

            if (!empty($newValues)) {
                $operations[] = $this->operation($linkedEpisode, $newValues);
            }
        }

        return $operations;
    }

    /**
     * The live episodes of a season.
     *
     * @param Season $season
     *
     * @return Collection
     */
    private function liveEpisodes(Season $season): Collection
    {
        return Episode::withoutGlobalScopes()
            ->where('season_id', '=', $season->id)
            ->whereNull('deleted_at')
            ->get();
    }

    /**
     * The operations that move a kind of row and keep the better one where a person has both.
     *
     * @param Collection    $rows
     * @param string        $idColumn
     * @param int           $duplicateID
     * @param int           $keeperID
     * @param callable      $isDuplicateBetter
     * @param callable|null $fills
     *
     * @return array The operations and the number of people affected.
     */
    private function rankedOperations(Collection $rows, string $idColumn, int $duplicateID, int $keeperID, callable $isDuplicateBetter, ?callable $fills = null, ?callable $pairedOperations = null): array
    {
        $keeperRows = $rows->where($idColumn, '=', $keeperID)->keyBy('user_id');
        $operations = [];
        $count = 0;

        foreach ($rows->where($idColumn, '=', $duplicateID) as $duplicateRow) {
            if ($duplicateRow->getRawOriginal('deleted_at') !== null) {
                continue;
            }

            $count++;
            $keeperRow = $keeperRows->get($duplicateRow->user_id);

            if ($keeperRow === null) {
                $operations[] = $this->operation($duplicateRow, [$idColumn => $keeperID]);
                continue;
            }

            $isKeeperRowRemoved = $keeperRow->getRawOriginal('deleted_at') !== null;
            $isDuplicateWinning = $isKeeperRowRemoved || $isDuplicateBetter($duplicateRow, $keeperRow);
            [$winner, $loser] = $isDuplicateWinning ? [$duplicateRow, $keeperRow] : [$keeperRow, $duplicateRow];

            if ($isDuplicateWinning) {
                $operations[] = $this->operation($keeperRow, [$idColumn => 0], true);
                $operations[] = $this->operation($duplicateRow, [$idColumn => $keeperID]);
                $operations[] = $this->operation($keeperRow, [$idColumn => $duplicateID], false, [$idColumn => 0]);
            }

            $filledValues = $fills === null || $isKeeperRowRemoved ? [] : $fills($winner, $loser);

            if (!empty($filledValues)) {
                $operations[] = $this->operation($winner, $filledValues);
            }

            if ($pairedOperations !== null && !$isKeeperRowRemoved) {
                array_push($operations, ...$pairedOperations($winner, $loser));
            }
        }

        return [$operations, $count];
    }

    /**
     * The operations that move a kind of row and leave the duplicate's where a person has both.
     *
     * @param Collection $rows
     * @param string     $idColumn
     * @param int        $duplicateID
     * @param int        $keeperID
     *
     * @return array The operations and the number of people affected.
     */
    private function movedOperations(Collection $rows, string $idColumn, int $duplicateID, int $keeperID): array
    {
        $keeperUserIDs = $rows->where($idColumn, '=', $keeperID)->pluck('user_id')->flip();
        $duplicateRows = $rows->where($idColumn, '=', $duplicateID);

        return [
            $duplicateRows
                ->reject(fn (Model $row) => $keeperUserIDs->has($row->user_id))
                ->map(fn (Model $row) => $this->operation($row, [$idColumn => $keeperID]))
                ->values()
                ->all(),
            $duplicateRows->count(),
        ];
    }

    /**
     * The operations that move watched episodes to the same episode of the title that stays.
     *
     * @param Model $duplicate
     * @param Model $keeper
     *
     * @return array The operations, the number of watches, and the episodes the title that stays lacks.
     */
    private function watchOperations(Model $duplicate, Model $keeper): array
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

            array_push($operations, ...$this->watchOperation($watch, $targetEpisodeID, $keeperWatches->get($watch->user_id . ':' . $targetEpisodeID)));
        }

        return [$operations, $watches->count(), array_values(array_unique($missingEpisodes))];
    }

    /**
     * The operations that move the duplicate manga's reads to the chapters and volumes of the one that stays.
     *
     * Only needed when the kept manga has a catalog of its own: otherwise
     * the duplicate's chapters and volumes move over with their reads.
     * Chapters and volumes are matched by number.
     *
     * @param Manga $duplicate
     * @param Manga $keeper
     *
     * @return array The operations and the chapters and volumes the kept manga is missing.
     */
    private function mangaReadOperations(Manga $duplicate, Manga $keeper): array
    {
        $liveRows = fn (string $modelClass, Manga $manga) => $modelClass::withoutGlobalScopes()
            ->where('manga_id', '=', $manga->id)
            ->whereNull('deleted_at');

        if (!$liveRows(Volume::class, $keeper)->exists() && !$liveRows(Chapter::class, $keeper)->exists()) {
            return [[], []];
        }

        $operations = [];
        $missing = [];

        foreach ([[Chapter::class, UserReadChapter::class, 'chapter_id', 'chapter :x'], [Volume::class, UserReadVolume::class, 'volume_id', 'volume :x']] as [$itemClass, $readClass, $column, $label]) {
            $keeperIDs = $liveRows($itemClass, $keeper)->whereNotNull('number')->pluck('id', 'number')
                ->mapWithKeys(fn ($id, $number) => [(string) (float) $number => $id]);
            $duplicateItems = $liveRows($itemClass, $duplicate)->get(['id', 'number'])->keyBy('id');
            $readItemIDs = $readClass::whereIn($column, $duplicateItems->keys())->distinct()->pluck($column);
            $pairs = [];

            foreach ($readItemIDs as $itemID) {
                $number = $duplicateItems->get($itemID)?->number;
                $keeperID = $number === null ? null : $keeperIDs->get((string) (float) $number);

                if ($keeperID === null) {
                    $missing[] = __($label, ['x' => $number === null ? '?' : (float) $number]);
                    continue;
                }

                $pairs[$itemID] = $keeperID;
            }

            array_push($operations, ...$this->readOperations($readClass, $column, $pairs));
        }

        return [$operations, array_values(array_unique($missing))];
    }

    /**
     * The operations that move or combine the reads of chapters or volumes into the ones that stay.
     *
     * A reader with reads of both keeps theirs, filling in missing dates.
     *
     * @param class-string<UserReadChapter|UserReadVolume> $readClass
     * @param string                                       $column
     * @param array                                        $pairs The kept item for each duplicate item.
     *
     * @return array
     */
    private function readOperations(string $readClass, string $column, array $pairs): array
    {
        if (empty($pairs)) {
            return [];
        }

        $reads = $readClass::whereIn($column, array_keys($pairs))->get();
        $keeperReads = $readClass::whereIn($column, array_values($pairs))
            ->whereIn('user_id', $reads->pluck('user_id')->unique())
            ->get()
            ->groupBy(fn (Model $read) => $read->user_id . ':' . $read->getAttribute($column));
        $operations = [];

        foreach ($reads as $read) {
            $targetID = $pairs[$read->getAttribute($column)];
            $keeperRead = $keeperReads->get($read->user_id . ':' . $targetID)?->first();

            if ($keeperRead === null) {
                $operations[] = $this->operation($read, [$column => $targetID]);
                continue;
            }

            $combinedValues = [];

            foreach (['started_at', 'completed_at'] as $dateColumn) {
                if ($keeperRead->getRawOriginal($dateColumn) === null && $read->getRawOriginal($dateColumn) !== null) {
                    $combinedValues[$dateColumn] = $read->getRawOriginal($dateColumn);
                }
            }

            if (!empty($combinedValues)) {
                $operations[] = $this->operation($keeperRead, $combinedValues);
            }
        }

        return $operations;
    }

    /**
     * The operations that move or combine one watched episode.
     *
     * @param UserWatchedEpisode      $watch
     * @param int                     $targetEpisodeID
     * @param UserWatchedEpisode|null $keeperWatch
     *
     * @return array
     */
    private function watchOperation(UserWatchedEpisode $watch, int $targetEpisodeID, ?UserWatchedEpisode $keeperWatch): array
    {
        if ($keeperWatch === null) {
            return [$this->operation($watch, ['episode_id' => $targetEpisodeID])];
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

        return empty($combinedValues) ? [] : [$this->operation($keeperWatch, $combinedValues)];
    }

    /**
     * The operations that move the external IDs to the title that stays.
     *
     * @param Model $duplicate
     * @param Model $keeper
     * @param array $externalIDs
     *
     * @return array
     */
    private function externalIDOperations(Model $duplicate, Model $keeper, array $externalIDs): array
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
     * @param Model $duplicate
     * @param Model $keeper
     *
     * @return array
     */
    private function slugOperations(Model $duplicate, Model $keeper): array
    {
        $morphClass = $keeper->getMorphClass();
        $previousSlugs = PreviousSlug::where('model_type', '=', $morphClass)
            ->where(fn ($query) => $query->where('model_id', '=', $duplicate->getKey())->orWhere('slug', '=', $duplicate->slug))
            ->get();
        $operations = $previousSlugs
            ->map(fn (PreviousSlug $previousSlug) => $this->operation($previousSlug, ['model_id' => $keeper->getKey()]))
            ->values()
            ->all();

        if (!$previousSlugs->contains('slug', $duplicate->slug)) {
            $operations[] = [
                'model' => PreviousSlug::class,
                'create' => ['model_type' => $morphClass, 'model_id' => $keeper->getKey(), 'slug' => $duplicate->slug],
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

        // The kept entry reads as much as either entry did; the reads themselves move with the chapters.
        foreach (['chapters_read', 'volumes_read', 'last_read_at'] as $column) {
            if ($loser->getRawOriginal($column) !== null && $loser->getRawOriginal($column) > $winner->getRawOriginal($column)) {
                $filledValues[$column] = $loser->getRawOriginal($column);
            }
        }

        return $filledValues;
    }

    /**
     * Whether the duplicate's rating survives over the kept one's.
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
     * One kind of row of the entries with the IDs.
     *
     * @param string $modelClass
     * @param string $morphName
     * @param Model  $entry
     * @param array  $entryIDs
     *
     * @return Collection
     */
    private function rowsOf(string $modelClass, string $morphName, Model $entry, array $entryIDs): Collection
    {
        return $modelClass::withoutGlobalScopes()
            ->where($morphName . '_type', '=', $entry->getMorphClass())
            ->whereIn($morphName . '_id', $entryIDs)
            ->get();
    }

    /**
     * The live episodes of a title with their season numbers.
     *
     * @param Model $anime
     *
     * @return Collection
     */
    private function episodesOf(Model $anime): Collection
    {
        return DB::table(Episode::TABLE_NAME)
            ->join(Season::TABLE_NAME, Season::TABLE_NAME . '.id', '=', Episode::TABLE_NAME . '.season_id')
            ->where(Season::TABLE_NAME . '.anime_id', '=', $anime->getKey())
            ->whereNull(Season::TABLE_NAME . '.deleted_at')
            ->whereNull(Episode::TABLE_NAME . '.deleted_at')
            ->get([Episode::TABLE_NAME . '.id', Episode::TABLE_NAME . '.number', Season::TABLE_NAME . '.number as season_number']);
    }

    /**
     * The model class of the entries a merge is about.
     *
     * @param TitleMerge $merge
     *
     * @return string
     */
    private function modelClass(TitleMerge $merge): string
    {
        return Relation::getMorphedModel($merge->model_type) ?? $merge->model_type;
    }

    /**
     * An entry's name and ID for an owner alert.
     *
     * @param Model $entry
     *
     * @return string
     */
    private function name(Model $entry): string
    {
        return EntryPresentation::displayName($entry) . ' (ID: ' . $entry->getKey() . ')';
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
     * Counts again what the readers of the given titles read, now that reads moved.
     *
     * @param Model|null ...$titles
     *
     * @return void
     */
    private function refreshReadingSummaries(?Model ...$titles): void
    {
        $mangaIDs = collect($titles)
            ->filter()
            ->map(fn (Model $title) => match (true) {
                $title instanceof Manga => $title->getKey(),
                $title instanceof Chapter, $title instanceof Volume => $title->getAttribute('manga_id'),
                default => null,
            })
            ->filter()
            ->unique();

        if ($mangaIDs->isEmpty()) {
            return;
        }

        $readingService = app(MangaReadingService::class);

        UserLibrary::query()
            ->where('trackable_type', '=', Manga::class)
            ->whereIn('trackable_id', $mangaIDs)
            ->with('user')
            ->lazyById()
            ->each(fn (UserLibrary $userLibrary) => $userLibrary->user && $readingService->refreshSummary($userLibrary->user, $userLibrary->trackable_id));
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

        if (!$isQuiet && ($row instanceof UserReadChapter || $row instanceof UserReadVolume)) {
            User::find($row->user_id)?->bumpStateVersion();
        }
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

        $restoredIDs = array_filter($operation['old'], fn (string $column) => str_ends_with($column, '_id'), ARRAY_FILTER_USE_KEY);
        $this->persist($row, $operation['old'], in_array(0, $restoredIDs, true));
    }

    /**
     * Make sure the staff member may merge entries.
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
