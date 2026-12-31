<?php

namespace App\Http\Controllers\API\v1;

use App\Enums\ImportBehavior;
use App\Enums\ImportService;
use App\Enums\MediaCollection;
use App\Enums\UserLibraryKind;
use App\Enums\UserLibraryStatus;
use App\Exceptions\UnsupportedLibraryExportException;
use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\AddToLibraryRequest;
use App\Http\Requests\ClearUserLibraryRequest;
use App\Http\Requests\DeleteFromLibraryRequest;
use App\Http\Requests\GetLibraryIndexRequest;
use App\Http\Requests\GetLibraryRequest;
use App\Http\Requests\GetLibrarySyncRequest;
use App\Http\Requests\LibraryImportRequest;
use App\Http\Requests\MergeLocalLibraryRequest;
use App\Http\Requests\UpdateLibraryRequest;
use App\Http\Resources\AnimeResourceBasic;
use App\Http\Resources\GameResourceBasic;
use App\Http\Resources\LiteratureResourceBasic;
use App\Http\Resources\MediaResource;
use App\Jobs\EvaluateAchievementsJob;
use App\Jobs\ProcessLocalLibraryImport;
use App\Models\Achievement;
use App\Models\Anime;
use App\Models\Episode;
use App\Models\Game;
use App\Models\Manga;
use App\Models\MediaRating;
use App\Models\Season;
use App\Models\User;
use App\Models\UserFavorite;
use App\Models\UserLibrary;
use App\Models\UserReminder;
use App\Scopes\IgnoreListScope;
use App\Services\AchievementService;
use App\Services\LibraryImporter;
use App\Services\LibraryImportParser;
use App\Traits\Controller\WithStateVersionETag;
use App\Traits\Model\Remindable;
use BenSampo\Enum\Exceptions\InvalidEnumKeyException;
use BenSampo\Enum\Exceptions\InvalidEnumMemberException;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\GoneHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Throwable;

class LibraryController extends Controller
{
    use WithStateVersionETag;

    /**
     * Returns the authenticated user's library with the given status.
     *
     *
     * @throws InvalidEnumKeyException
     * @throws InvalidEnumMemberException
     * @throws ConnectionException
     */
    public function index(GetLibraryRequest $request, User $user): JsonResponse
    {
        $data = $request->validated();
        $kind = (int) ($data['kind'] ?? UserLibraryKind::Anime);

        // Get the library status
        if (is_numeric($data['status'])) {
            $userLibraryStatus = UserLibraryStatus::fromValue((int) $data['status']);
        } else {
            $userLibraryStatus = UserLibraryStatus::fromKey($data['status']);
        }

        $limit = (int) ($data['limit'] ?? 25);
        $page = max(1, (int) ($data['page'] ?? 1));
        $offset = isset($data['offset'])
            ? max(0, (int) $data['offset'])
            : ($page - 1) * $limit;

        $notModified = $this->returnIfNotModified($request, $user, [
            'kind' => $kind,
            'status' => $userLibraryStatus->value,
            'limit' => $limit,
            'offset' => $offset,
            'sort' => $request->query('sort'),
            'targetUserId' => $user->id,
        ]);
        if ($notModified !== null) {
            return $notModified;
        }
        $etag = $this->stateVersionETag($user, [
            'kind' => $kind,
            'status' => $userLibraryStatus->value,
            'limit' => $limit,
            'offset' => $offset,
            'sort' => $request->query('sort'),
            'targetUserId' => $user->id,
        ]);

        $page = max(1, (int) ($data['page'] ?? 1));

        // Get morph class
        $morphClass = match ($kind) {
            UserLibraryKind::Manga => Manga::class,
            UserLibraryKind::Game => Game::class,
            default => Anime::class,
        };

        $query = $user->whereTracked($morphClass)
            ->withoutGlobalScopes([IgnoreListScope::class])
            ->when(auth()->id() !== $user->id, function (Builder $query) {
                $query->where(UserLibrary::TABLE_NAME.'.is_hidden', '=', false);
            })
            ->sortViaRequest($request)
            ->with([
                'genres', 'mediaLanguages', 'media', 'mediaStat', 'studios', 'themes', 'translation', 'mediaRatings' => function ($query) use ($user) {
                    $query->where([
                        ['user_id', '=', $user->id],
                    ]);
                },
            ])
            ->when($morphClass === Anime::class, function ($query) {
                $query->with(['latestAiredEpisode', 'nextEpisode']);
            })
            ->wherePivot('status', '=', $userLibraryStatus->value)
            ->withExists([
                'favoriters as isFavorited' => function ($query) use ($morphClass, $user) {
                    $query->where('favorable_type', '=', $morphClass)
                        ->where('user_id', '=', $user->id);
                },
            ])
            ->when(in_array(Remindable::class, class_uses_recursive($morphClass)), function ($query) use ($morphClass, $user) {
                $query->withExists([
                    'reminderers as isReminded' => function ($query) use ($morphClass, $user) {
                        $query->where('remindable_type', '=', $morphClass)
                            ->where('user_id', '=', $user->id);
                    },
                ]);
            });

        $total = (clone $query)->count();
        $items = (clone $query)->skip($offset)->take($limit)->get();

        $nextOffset = $offset + $items->count();
        $nextPageURL = null;
        if ($items->count() === $limit && $nextOffset < $total) {
            $nextQuery = array_merge($request->query(), [
                'offset' => $nextOffset,
                'page' => $page + 1,
            ]);
            $nextPageURL = $request->getPathInfo().'?'.http_build_query($nextQuery);
        }

        // Get data collection
        $resourceData = match ($kind) {
            UserLibraryKind::Manga => ['literatures' => LiteratureResourceBasic::collection($items)],
            UserLibraryKind::Game => ['games' => GameResourceBasic::collection($items)],
            default => ['shows' => AnimeResourceBasic::collection($items)],
        };

        return JSONResult::success([
            'data' => $resourceData,
            'next' => $nextPageURL,
            'total' => $total,
        ])->withHeaders($this->stateVersionHeaders($etag, $user));
    }

    /**
     * Returns the authenticated user's library delta across every sync stream.
     */
    public function sync(GetLibrarySyncRequest $request): JsonResponse
    {
        $data = $request->validated();

        $user = auth()->user();
        $limit = (int) ($data['limit'] ?? 10000);
        $since = $data['since'] ?? [];
        $syncTime = now()->timestamp;

        $entries = $this->syncEntries($user, $since['entries'] ?? [], $limit, $syncTime);
        $results = collect(UserLibraryKind::syncStreams())
            ->map(fn (string $morphClass, string $stream) => $this->syncTrackables(
                $user,
                $morphClass,
                $since[$stream] ?? [],
                $limit,
                $entries['referencedIDs'][$morphClass] ?? [],
                $syncTime
            ));
        $streams = $results->map(fn (array $result) => $result['stream'])->all();

        return JSONResult::success([
            'data' => [
                'attributes' => [
                    'syncTime' => $syncTime,
                    'streams' => ['entries' => $entries['stream'], ...$streams],
                ],
                'relationships' => [
                    'entries' => $entries['rows'],
                    'trackables' => $results->flatMap(fn (array $result) => $result['rows'])->all(),
                    'episodes' => $this->syncEpisodes($user),
                ],
            ],
        ])->withHeaders([
            'X-State-Version' => (string) $user->state_version,
            'Cache-Control' => 'private, no-cache',
        ]);
    }

    /**
     * Returns the complete index of a user's library for one kind.
     *
     * @param GetLibraryIndexRequest $request
     * @param User $user
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function libraryIndex(GetLibraryIndexRequest $request, User $user): JsonResponse
    {
        $viewer = auth()->user();

        if ($viewer !== null && !$viewer->canInteractWith($user)) {
            throw new AuthorizationException(__('You are not allowed to engage with this user.'));
        }

        $kind = (int) $request->validated('kind');
        $morphClass = match ($kind) {
            UserLibraryKind::Manga => Manga::class,
            UserLibraryKind::Game => Game::class,
            default => Anime::class,
        };

        $fingerprint = [
            'route' => 'library.index',
            'kind' => $kind,
            'viewerId' => auth()->id(),
            'tvRating' => $request->tvRating(),
            'locale' => app()->getLocale(),
        ];
        $notModified = $this->returnIfNotModified($request, $user, $fingerprint);
        if ($notModified !== null) {
            return $notModified;
        }
        $etag = $this->stateVersionETag($user, $fingerprint);

        $isOwner = auth()->id() === $user->id;
        $table = $morphClass::TABLE_NAME;
        $libraryTable = UserLibrary::TABLE_NAME;

        $trackables = $morphClass::withoutGlobalScopes([IgnoreListScope::class])
            ->with(['translation', 'media', 'genres', 'mediaStat', 'studios'])
            ->when($morphClass === Anime::class, function ($query) {
                $query->with(['latestAiredEpisode', 'nextEpisode']);
            })
            ->whereIn($table . '.id', function ($sub) use ($libraryTable, $morphClass, $user, $isOwner) {
                $sub->select('trackable_id')
                    ->from($libraryTable)
                    ->where('user_id', '=', $user->id)
                    ->where('trackable_type', '=', $morphClass)
                    ->whereNull('deleted_at')
                    ->when(!$isOwner, function ($query) {
                        $query->where('is_hidden', '=', false);
                    });
            })
            ->lazy(500);

        $trackableRows = [];
        $visibleIDs = [];

        foreach ($trackables as $trackable) {
            $trackableRows[] = $this->buildTrackableRow($trackable, $morphClass);
            $visibleIDs[$trackable->id] = true;
        }

        $entries = $this->libraryEntryRowsQuery($user)
            ->where($libraryTable . '.trackable_type', '=', $morphClass)
            ->when(!$isOwner, function ($query) use ($libraryTable) {
                $query->where($libraryTable . '.is_hidden', '=', false);
            })
            ->orderByDesc($libraryTable . '.updated_at')
            ->orderByDesc($libraryTable . '.id')
            ->lazy(500);

        $entryRows = [];
        $emittedIDs = [];

        foreach ($entries as $entry) {
            if (!isset($visibleIDs[$entry->trackable_id]) || isset($emittedIDs[$entry->trackable_id])) {
                continue;
            }
            $emittedIDs[$entry->trackable_id] = true;

            $row = $this->buildEntryRow($entry);

            if (!$isOwner) {
                $row['isReminded'] = false;
                $row['remindedAt'] = null;
            }

            $entryRows[] = $row;
        }

        return JSONResult::success([
            'data' => [
                'relationships' => [
                    'entries' => $entryRows,
                    'trackables' => $trackableRows,
                ],
            ],
        ])->withHeaders($this->stateVersionHeaders($etag, $user));
    }

    /**
     * Returns the user-state delta over `user_libraries`.
     *
     * @param User $user
     * @param array $since
     * @param int $limit
     * @param int $syncTime
     *
     * @return array
     */
    private function syncEntries(User $user, array $since, int $limit, int $syncTime): array
    {
        $libraryTable = UserLibrary::TABLE_NAME;

        $query = $this->libraryEntryRowsQuery($user)
            ->whereIn($libraryTable . '.trackable_type', array_values(UserLibraryKind::syncStreams()));

        $cursor = $this->applyCursor($query, $libraryTable, $since, true);

        // Total rows past the cursor.
        $total = (clone $query)->count();

        // The loop below enforces `limit`.
        $rowsCursor = $query
            ->orderBy($libraryTable . '.updated_at')
            ->orderBy($libraryTable . '.id')
            ->lazy(500);

        $rows = [];
        $referencedIDs = [];
        $count = 0;
        $lastRow = null;

        foreach ($rowsCursor as $row) {
            if ($count < $limit) {
                $rows[] = $this->buildEntryRow($row);
                $lastRow = $row;

                if ($row->deleted_at === null) {
                    $referencedIDs[$row->trackable_type][] = $row->trackable_id;
                }
            }
            $count++;

            if ($count > $limit) {
                break;
            }
        }

        return [
            'stream' => [
                'hasMore' => $count > $limit,
                'total' => $total,
                'nextSince' => $this->nextCursor($lastRow, $cursor, $syncTime),
            ],
            'rows' => $rows,
            'referencedIDs' => $referencedIDs,
        ];
    }

    /**
     * Returns the query of a user's library rows joined with their rating, favorite and reminder.
     *
     * @param User $user
     *
     * @return Builder
     */
    private function libraryEntryRowsQuery(User $user): Builder
    {
        $libraryTable = UserLibrary::TABLE_NAME;
        $ratingsTable = MediaRating::TABLE_NAME;
        $favoritesTable = UserFavorite::TABLE_NAME;
        $remindersTable = UserReminder::TABLE_NAME;

        // Only `user_libraries` soft-deletes.
        return UserLibrary::leftJoin($ratingsTable, function ($join) use ($ratingsTable, $libraryTable) {
            $join->on($ratingsTable . '.user_id', '=', $libraryTable . '.user_id')
                ->on($ratingsTable . '.model_id', '=', $libraryTable . '.trackable_id')
                ->on($ratingsTable . '.model_type', '=', $libraryTable . '.trackable_type');
        })
            ->leftJoin($favoritesTable, function ($join) use ($favoritesTable, $libraryTable) {
                $join->on($favoritesTable . '.user_id', '=', $libraryTable . '.user_id')
                    ->on($favoritesTable . '.favorable_id', '=', $libraryTable . '.trackable_id')
                    ->on($favoritesTable . '.favorable_type', '=', $libraryTable . '.trackable_type');
            })
            ->leftJoin($remindersTable, function ($join) use ($remindersTable, $libraryTable) {
                $join->on($remindersTable . '.user_id', '=', $libraryTable . '.user_id')
                    ->on($remindersTable . '.remindable_id', '=', $libraryTable . '.trackable_id')
                    ->on($remindersTable . '.remindable_type', '=', $libraryTable . '.trackable_type');
            })
            ->where($libraryTable . '.user_id', '=', $user->id)
            ->select([
                $libraryTable . '.*',
                $ratingsTable . '.id as rating_id',
                $ratingsTable . '.rating as rating_score',
                $ratingsTable . '.description as rating_description',
                $ratingsTable . '.is_spoiler as rating_is_spoiler',
                $ratingsTable . '.recommendation as rating_recommendation',
                $ratingsTable . '.created_at as rating_created_at',
                $ratingsTable . '.updated_at as rating_updated_at',
                $favoritesTable . '.id as favorite_id',
                $favoritesTable . '.created_at as favorited_at',
                $remindersTable . '.id as reminder_id',
                $remindersTable . '.created_at as reminded_at',
            ]);
    }

    /**
     * Returns the catalog delta over one trackable table.
     *
     * @param User $user
     * @param string $morphClass
     * @param array $since
     * @param int $limit
     * @param array $referencedIDs
     * @param int $syncTime
     *
     * @return array
     */
    private function syncTrackables(User $user, string $morphClass, array $since, int $limit, array $referencedIDs, int $syncTime): array
    {
        $table = $morphClass::TABLE_NAME;
        $libraryTable = UserLibrary::TABLE_NAME;

        $query = $this->trackableQuery($morphClass)
            ->with(['translation', 'media', 'genres', 'mediaStat', 'studios'])
            ->when($morphClass === Anime::class, function ($query) {
                $query->with(['latestAiredEpisode', 'nextEpisode']);
            })
            ->whereIn($table . '.id', function ($sub) use ($libraryTable, $morphClass, $user) {
                $sub->select('trackable_id')
                    ->from($libraryTable)
                    ->where('user_id', '=', $user->id)
                    ->where('trackable_type', '=', $morphClass)
                    ->whereNull('deleted_at');
            });

        $cursor = $this->applyCursor($query, $table, $since, false);

        $total = (clone $query)->count();

        $models = $query
            ->orderBy($table . '.updated_at')
            ->orderBy($table . '.id')
            ->limit($limit + 1)
            ->get();

        $hasMore = $models->count() > $limit;
        $models = $models->take($limit);
        $lastRow = $models->last();

        // A trackable an entry has just started pointing at predates the cursor.
        $gapIDs = array_diff($referencedIDs, $models->pluck('id')->all());

        if (!empty($gapIDs)) {
            $models = $models->concat(
                $this->trackableQuery($morphClass)
                    ->with(['translation', 'media', 'genres', 'mediaStat', 'studios'])
                    ->when($morphClass === Anime::class, function ($query) {
                        $query->with(['latestAiredEpisode', 'nextEpisode']);
                    })
                    ->whereIn($table . '.id', $gapIDs)
                    ->get()
            );
        }

        return [
            'stream' => [
                'hasMore' => $hasMore,
                'total' => $total,
                'nextSince' => $this->nextCursor($lastRow, $cursor, $syncTime),
            ],
            'rows' => $models->map(fn ($model) => $this->buildTrackableRow($model, $morphClass))->all(),
        ];
    }

    /**
     * Returns the query of the given trackable model without its global scopes.
     *
     * @param string $morphClass
     *
     * @return Builder
     */
    private function trackableQuery(string $morphClass): Builder
    {
        return $morphClass::withoutGlobalScopes();
    }

    /**
     * Returns the episodes of the user's reminded shows inside the reminder window.
     *
     * @param User $user
     *
     * @return array
     */
    private function syncEpisodes(User $user): array
    {
        $remindedIDs = UserReminder::where('user_id', '=', $user->id)
            ->where('remindable_type', '=', Anime::class)
            ->pluck('remindable_id');

        if ($remindedIDs->isEmpty()) {
            return [];
        }

        $episodeTable = Episode::TABLE_NAME;
        $seasonTable = Season::TABLE_NAME;
        $days = (int) config('library.reminder_window_days', 14);

        return Episode::join($seasonTable, $seasonTable . '.id', '=', $episodeTable . '.season_id')
            ->whereNull($seasonTable . '.deleted_at')
            ->whereIn($seasonTable . '.anime_id', $remindedIDs)
            ->whereNotNull($episodeTable . '.started_at')
            ->whereBetween($episodeTable . '.started_at', [now(), now()->addDays($days)])
            ->with(['media'])
            ->select([
                $episodeTable . '.*',
                $seasonTable . '.anime_id as trackable_id',
                $seasonTable . '.number as season_number',
            ])
            ->orderBy($episodeTable . '.started_at')
            ->get()
            ->map(function (Episode $episode) {
                $banner = $episode->media->where('collection_name', '=', MediaCollection::Banner)
                    ->sortBy('order_column')
                    ->first();

                return [
                    'id' => (string) $episode->public_id,
                    'trackableID' => (string) $episode->trackable_id,
                    'numberTotal' => (int) $episode->number_total,
                    'number' => (int) $episode->number,
                    'seasonNumber' => (int) $episode->season_number,
                    'startedAt' => $episode->started_at?->timestamp,
                    'banner' => $banner ? MediaResource::make($banner) : null,
                    // TODO: Remove once the app release after 1.15.1 is out, which reads `banner` instead.
                    'bannerURL' => $banner?->getFullUrl(),
                ];
            })
            ->all();
    }

    /**
     * Narrows the query to the rows past the given cursor.
     *
     * @param mixed $query
     * @param string $table
     * @param array $since
     * @param bool $withTombstones
     *
     * @return null|array
     */
    private function applyCursor(mixed $query, string $table, array $since, bool $withTombstones): ?array
    {
        if (empty($since['updated_at'])) {
            return null;
        }

        // A formatted string binding keeps microsecond precision.
        $sinceUpdatedAt = Carbon::parse($since['updated_at']);
        $boundary = $sinceUpdatedAt->format('Y-m-d H:i:s.u');
        $id = (int) ($since['id'] ?? 0);

        // A cursor older than the tombstone-retention horizon is stale.
        $horizon = now()->subDays((int) config('library.tombstone_retention_days', 90));
        $freshness = isset($since['synced_at'])
            ? Carbon::createFromTimestamp((int) $since['synced_at'])
            : $sinceUpdatedAt;

        if ($freshness->lt($horizon)) {
            throw new GoneHttpException(__('Your sync cursor has expired. Restart the sync without a cursor.'));
        }

        if ($withTombstones) {
            $query->withTrashed();
        }

        $query->where(function ($outer) use ($table, $boundary, $id) {
            $outer->where($table . '.updated_at', '>', $boundary)
                ->orWhere(function ($inner) use ($table, $boundary, $id) {
                    $inner->where($table . '.updated_at', '=', $boundary)
                        ->where($table . '.id', '>', $id);
                });
        });

        return ['updatedAt' => $boundary, 'id' => (string) $id];
    }

    /**
     * Returns the cursor the next round of a stream resumes from.
     *
     * @param mixed $lastRow
     * @param null|array $incoming
     * @param int $syncTime
     *
     * @return null|array
     */
    private function nextCursor(mixed $lastRow, ?array $incoming, int $syncTime): ?array
    {
        // `updatedAt` is opaque and only ever echoed back.
        if ($lastRow !== null) {
            return [
                'updatedAt' => Carbon::parse($lastRow->updated_at)->format('Y-m-d H:i:s.u'),
                'id' => (string) $lastRow->id,
                'syncedAt' => $syncTime,
            ];
        }

        if ($incoming === null) {
            return null;
        }

        return $incoming + ['syncedAt' => $syncTime];
    }

    /**
     * Adds a model to the authenticated user's library
     *
     *
     * @throws InvalidEnumKeyException
     * @throws InvalidEnumMemberException
     * @throws Throwable
     */
    public function create(AddToLibraryRequest $request): JsonResponse
    {
        $data = $request->validated();

        // Get the authenticated user
        $user = auth()->user();

        // Get the library status
        $userLibraryStatus = is_numeric($data['status'])
            ? UserLibraryStatus::fromValue((int) $data['status'])
            : UserLibraryStatus::fromKey($data['status']);

        // Get the models
        $libraryKind = UserLibraryKind::fromValue((int) $data['kind']);
        $modelClass = match ($libraryKind->value) {
            UserLibraryKind::Manga => Manga::class,
            UserLibraryKind::Game => Game::class,
            default => Anime::class,
        };
        $modelIDs = $data['model_ids'] ?? [$data['model_id']];
        $models = $modelClass::withoutGlobalScopes()
            ->whereIn('id', $modelIDs)
            ->with(['translation', 'media', 'genres', 'mediaStat'])
            ->get();

        if ($models->isEmpty()) {
            throw new ModelNotFoundException(__('No valid titles were found to add to your library.'));
        }

        // The raw upsert bypasses `$dateFormat`; format explicitly for microsecond precision.
        $modelType = $models->first()->getMorphClass();
        $now = now()->format('Y-m-d H:i:s.u');

        $userLibraries = $user->library()
            ->where('trackable_type', '=', $modelType)
            ->whereIn('trackable_id', $modelIDs)
            ->get()
            ->keyBy('trackable_id');

        $records = $models->map(function ($model) use ($user, $userLibraries, $userLibraryStatus, $modelType, $now) {
            $existingUserLibraryModel = $userLibraries->get($model->id) ?? new UserLibrary;
            $existingUserLibraryModel->updateStatus($userLibraryStatus->value);

            return [
                'user_id' => $user->id,
                'trackable_type' => $modelType,
                'trackable_id' => $model->id,
                'status' => $userLibraryStatus->value,
                'started_at' => $existingUserLibraryModel->started_at,
                'ended_at' => $existingUserLibraryModel->ended_at,
                'deleted_at' => null,
                'created_at' => $existingUserLibraryModel->created_at ?? $now,
                'updated_at' => $now,
            ];
        })->all();

        // A title the user has never tracked before is reminded unless it lands in a muted list.
        $addedModels = $models->reject(fn ($model) => $userLibraries->has($model->id));

        // A title already sitting in a muted list keeps whatever reminder the user gave it.
        $mutedModels = $models->reject(function ($model) use ($userLibraries) {
            $status = $userLibraries->get($model->id)?->status;
            return $status !== null && !UserLibraryStatus::enablesRemindersByDefault($status);
        });

        // Clearing `deleted_at` restores a soft-deleted row on re-add.
        DB::transaction(function () use ($records, $user, $mutedModels, $addedModels, $userLibraryStatus) {
            UserLibrary::upsert(
                $records,
                ['user_id', 'trackable_type', 'trackable_id'],
                ['status', 'started_at', 'ended_at', 'deleted_at', 'updated_at']
            );

            if (UserLibraryStatus::enablesRemindersByDefault($userLibraryStatus->value)) {
                $user->remind($addedModels);
            } else {
                $user->unremind($mutedModels);
            }

            $user->bumpStateVersion();
        });

        EvaluateAchievementsJob::dispatch($user);

        if ((bool) ($data['from_archive'] ?? false)) {
            $explorer = Achievement::where('code', '=', 'explorer')->first();

            if ($explorer !== null) {
                app(AchievementService::class)->grant($user, $explorer);
            }
        }

        // Fetch upserted models
        $userLibraries = $user->library()
            ->where('trackable_type', '=', $modelType)
            ->whereIn('trackable_id', $models->pluck('id'))
            ->get();

        // Map each trackable model to its library entry in memory
        $modelMap = $models->keyBy('id');
        foreach ($userLibraries as $library) {
            if (isset($modelMap[$library->trackable_id])) {
                $library->setRelation('trackable', $modelMap[$library->trackable_id]);
            }
        }

        // Make searchable
        $userLibraries->searchable();

        // Project each row into the LibrarySyncEntry shape for the response.
        $entries = $this->libraryEntryRowsQuery($user)
            ->whereIn(UserLibrary::TABLE_NAME . '.id', $userLibraries->pluck('id'))
            ->get()
            ->map(fn ($library) => $this->buildEntryRow($library));

        // Successful response
        return JSONResult::success([
            'data' => [
                'attributes' => [
                    'status' => $userLibraryStatus->value,
                    'isFavorited' => $entries->every('isFavorited'),
                    'isReminded' => $entries->every('isReminded'),
                    'isHidden' => $entries->every('isHidden'),
                    'rewatchCount' => $entries->count() === 1 ? $entries->first()['rewatchCount'] : 0,
                ],
                'relationships' => [
                    'libraries' => $entries->all(),
                ],
            ],
        ]);
    }

    /**
     * Update a model in the authenticated user's library
     *
     *
     * @throws AuthorizationException
     * @throws Throwable
     */
    public function update(UpdateLibraryRequest $request): JsonResponse
    {
        $data = $request->validated();

        // Authenticated user
        $user = auth()->user();

        // Determine library kind and morph type
        $libraryKind = UserLibraryKind::fromValue((int) $data['kind']);
        $modelType = match ($libraryKind->value) {
            UserLibraryKind::Manga => Manga::class,
            UserLibraryKind::Game => Game::class,
            default => Anime::class,
        };

        // Get the authenticated user
        $modelIDs = $data['model_ids'] ?? [$data['model_id']];
        $userLibraries = $user->library()
            ->where('trackable_type', '=', $modelType)
            ->whereIn('trackable_id', $modelIDs)
            ->get();

        if ($userLibraries->isEmpty()) {
            throw new AuthorizationException(__('None of the selected titles are in your library.'));
        }

        // The raw upsert bypasses `$dateFormat`; format explicitly for microsecond precision.
        $now = now()->format('Y-m-d H:i:s.u');

        $records = $userLibraries->map(fn ($library) => [
            'user_id' => $library->user_id,
            'trackable_type' => $library->trackable_type,
            'trackable_id' => $library->trackable_id,
            'status' => $library->status,
            'is_hidden' => $data['is_hidden'] ?? $library->is_hidden,
            'rewatch_count' => $data['rewatch_count'] ?? $library->rewatch_count,
            'updated_at' => $now,
        ])->all();

        DB::transaction(function () use ($records, $user) {
            UserLibrary::upsert(
                $records,
                ['user_id', 'trackable_type', 'trackable_id'],
                ['is_hidden', 'rewatch_count', 'updated_at']
            );

            $user->bumpStateVersion();
        });

        // Successful response; `relationships.libraries` stays empty here.
        return JSONResult::success([
            'data' => [
                'attributes' => [
                    'isHidden' => (bool) ($data['is_hidden'] ?? false),
                    'rewatchCount' => (int) ($data['rewatch_count'] ?? 0),
                ],
                'relationships' => [
                    'libraries' => [],
                ],
            ],
        ]);
    }

    /**
     * Removes a model from the authenticated user's library
     *
     *
     * @throws AuthorizationException
     * @throws Throwable
     */
    public function delete(DeleteFromLibraryRequest $request): JsonResponse
    {
        $data = $request->validated();

        // Get the authenticated user
        $user = auth()->user();

        // Get the models
        $libraryKind = UserLibraryKind::fromValue((int) $data['kind']);
        $modelClass = match ($libraryKind->value) {
            UserLibraryKind::Manga => Manga::class,
            UserLibraryKind::Game => Game::class,
            default => Anime::class,
        };
        $modelIDs = $data['model_ids'] ?? [$data['model_id']];
        $models = $modelClass::withoutGlobalScopes()
            ->whereIn('id', $modelIDs)
            ->get();

        // Library rows are soft-deleted; favorites/reminders are still hard-deleted.
        DB::transaction(function () use ($user, $models) {
            $user->untrack($models);
            $user->unfavorite($models);
            $user->unremind($models);

            $user->bumpStateVersion();
        });

        return JSONResult::success([
            'data' => [
                'attributes' => [
                    'status' => null,
                    'isFavorited' => null,
                    'isReminded' => null,
                    'isHidden' => null,
                ],
                'relationships' => [
                    'libraries' => [],
                ],
            ],
        ]);
    }

    /**
     * Allows the authenticated user to upload a library export file to be imported.
     *
     * @throws TooManyRequestsHttpException
     * @throws ValidationException
     */
    public function import(LibraryImportRequest $request): JsonResponse
    {
        $data = $request->validated();
        $user = auth()->user();

        try {
            $entriesByKind = LibraryImportParser::parseFile($data['file']);
        } catch (UnsupportedLibraryExportException $exception) {
            throw ValidationException::withMessages(['file' => $exception->getMessage()]);
        }

        $cooldownMessage = LibraryImporter::cooldownMessage($user, $entriesByKind);

        if ($cooldownMessage !== null) {
            throw new TooManyRequestsHttpException(config('import.cooldown_in_days') * 24 * 60 * 60, $cooldownMessage);
        }

        LibraryImporter::dispatch($user, $entriesByKind, ImportService::fromValue((int) $data['service']), ImportBehavior::fromValue((int) $data['behavior']));

        return JSONResult::success([
            'message' => match (true) {
                count($entriesByKind) > 1 => __('Your anime and manga import request has been submitted. You will be notified once it has been processed!'),
                isset($entriesByKind[UserLibraryKind::Manga]) => __('Your manga import request has been submitted. You will be notified once it has been processed!'),
                default => __('Your anime import request has been submitted. You will be notified once it has been processed!'),
            },
        ]);
    }

    /**
     * Bring a library kept without an account into the authenticated user's library.
     *
     * @param MergeLocalLibraryRequest $request
     *
     * @return JsonResponse
     */
    public function merge(MergeLocalLibraryRequest $request): JsonResponse
    {
        $data = $request->validated();
        $library = collect($data['library'])
            ->map(fn (array $entry): array => [
                'id' => (int) $entry['id'],
                'libraryKind' => UserLibraryKind::fromValue((int) $entry['kind'])->key,
                'libraryCategory' => (int) $entry['status'],
                'startDate' => isset($entry['startedAt']) ? (string) $entry['startedAt'] : null,
                'endDate' => isset($entry['endedAt']) ? (string) $entry['endedAt'] : null,
                'creationDate' => isset($entry['addedAt']) ? (string) $entry['addedAt'] : null,
            ]);

        dispatch(new ProcessLocalLibraryImport(auth()->user(), $library->toJson(), ImportBehavior::fromValue((int) $data['behavior'])));

        return JSONResult::success([
            'message' => __('Local Library import is in progress.'),
        ]);
    }

    /**
     * Delete the user's library.
     *
     *
     * @throws Throwable
     */
    public function clearLibrary(ClearUserLibraryRequest $request): JsonResponse
    {
        $data = $request->validated();

        // Get the authenticated user
        $user = auth()->user();

        // Get the user
        $libraryKind = UserLibraryKind::fromValue((int) $data['kind']);
        $type = match ($libraryKind->value) {
            UserLibraryKind::Anime => Anime::class,
            UserLibraryKind::Manga => Manga::class,
            UserLibraryKind::Game => Game::class
        };

        // Clear the specified library
        DB::transaction(function () use ($user, $type) {
            $user->clearLibrary($type);
            $user->clearFavorites($type);
            $user->clearReminders($type);
            $user->clearRatings($type);

            $user->bumpStateVersion();
        });

        return JSONResult::success();
    }

    /**
     * Projects a `UserLibrary` row into the entries-stream shape.
     *
     * @param UserLibrary $row
     * @return array
     */
    private function buildEntryRow(UserLibrary $row): array
    {
        $ratingID = $row->rating_id ?? null;
        $favoriteID = $row->favorite_id ?? null;
        $reminderID = $row->reminder_id ?? null;

        return [
            'id' => (string) $row->id,
            'kind' => UserLibraryKind::fromMorphClass($row->trackable_type),
            'trackableID' => (string) $row->trackable_id,
            'status' => (int) $row->status,
            'rewatchCount' => (int) $row->rewatch_count,
            'isHidden' => (bool) $row->is_hidden,
            'startedAt' => $row->started_at ? Carbon::parse($row->started_at)->timestamp : null,
            'endedAt' => $row->ended_at ? Carbon::parse($row->ended_at)->timestamp : null,
            'createdAt' => $row->created_at ? Carbon::parse($row->created_at)->timestamp : null,
            'updatedAt' => $row->updated_at ? Carbon::parse($row->updated_at)->timestamp : null,
            'deletedAt' => $row->deleted_at ? Carbon::parse($row->deleted_at)->timestamp : null,
            'isFavorited' => $favoriteID !== null,
            'favoritedAt' => isset($row->favorited_at) ? Carbon::parse($row->favorited_at)->timestamp : null,
            'isReminded' => $reminderID !== null,
            'remindedAt' => isset($row->reminded_at) ? Carbon::parse($row->reminded_at)->timestamp : null,
            'review' => $ratingID !== null
                ? [
                    'id' => (string) $ratingID,
                    'score' => (float) $row->rating_score,
                    'description' => $row->rating_description,
                    'isSpoiler' => (bool) $row->rating_is_spoiler,
                    'recommendation' => isset($row->rating_recommendation) ? (int) $row->rating_recommendation : null,
                    'createdAt' => isset($row->rating_created_at) ? Carbon::parse($row->rating_created_at)->timestamp : null,
                    'updatedAt' => isset($row->rating_updated_at) ? Carbon::parse($row->rating_updated_at)->timestamp : null,
                ]
                : null,
        ];
    }

    /**
     * Projects a catalog model into the trackables-stream shape.
     *
     * @param Anime|Manga|Game $trackable
     * @param string $morphClass
     * @return array
     */
    private function buildTrackableRow(Anime|Manga|Game $trackable, string $morphClass): array
    {
        $poster = $trackable->media->where('collection_name', '=', MediaCollection::Poster)
            ->sortBy('order_column')
            ->first();
        $banner = $trackable->media->where('collection_name', '=', MediaCollection::Banner)
            ->sortBy('order_column')
            ->first();
        $airingDate = match ($morphClass) {
            Anime::class => $trackable->broadcast_date?->timestamp,
            Manga::class => $trackable->publication_date?->timestamp,
            default => null,
        };
        $airTime = match ($morphClass) {
            Anime::class => $trackable->air_time,
            Manga::class => $trackable->publication_time,
            default => null,
        };
        $scheduleDay = match ($morphClass) {
            Anime::class => $trackable->local_air_day?->value,
            default => $trackable->local_publication_day?->value,
        };
        $scheduleSeason = match ($morphClass) {
            Anime::class => $trackable->air_season?->value,
            default => $trackable->publication_season?->value,
        };
        $episodeCount = match ($morphClass) {
            Anime::class => $trackable->episode_count,
            Manga::class => $trackable->chapter_count,
            default => $trackable->edition_count,
        };
        $seasonCount = match ($morphClass) {
            Anime::class => $trackable->season_count,
            Manga::class => $trackable->volume_count,
            default => null,
        };
        $firstAired = $trackable->started_at ?? $trackable->published_at;
        $lastAired = $trackable->ended_at;
        $studio = match ($morphClass) {
            Manga::class => $trackable->studios->firstWhere('pivot.is_serializer', '=', true),
            default => $trackable->studios->firstWhere('is_studio', '=', true),
        } ?? $trackable->studios->first();

        return [
            'id' => (string) $trackable->id,
            'kind' => UserLibraryKind::fromMorphClass($morphClass),
            'slug' => $trackable->slug,
            'title' => $trackable->title,
            'sortTitle' => $this->normalizedSortTitle($trackable->title),
            'tagline' => $trackable->tagline,
            'poster' => $poster ? MediaResource::make($poster) : null,
            'banner' => $banner ? MediaResource::make($banner) : null,
            // TODO: Remove the flat image keys once the app release after 1.15.1 is out, which reads `poster` and `banner` instead.
            'posterURL' => $poster?->getFullUrl(),
            'posterBackgroundColor' => $poster?->getCustomProperty('background_color'),
            'bannerURL' => $banner?->getFullUrl(),
            'bannerBackgroundColor' => $banner?->getCustomProperty('background_color'),
            'genresLocalized' => localized_list($trackable->genres->pluck('name')),
            'studioName' => $studio?->name,
            'mediaTypeID' => $trackable->media_type_id !== null ? (int) $trackable->media_type_id : null,
            'mediaTypeName' => $trackable->mediaType?->name,
            'statusID' => $trackable->status_id !== null ? (int) $trackable->status_id : null,
            'statusName' => $trackable->status?->name,
            'airingDate' => $airingDate,
            'airTime' => $airTime,
            'durationCount' => $trackable->duration,
            'popularityRank' => $trackable->mediaStat?->rank_total,
            'publicRating' => $trackable->mediaStat?->rating_average !== null ? (float) $trackable->mediaStat->rating_average : null,
            'tvRatingID' => $trackable->tv_rating_id !== null ? (int) $trackable->tv_rating_id : null,
            'tvRatingName' => $trackable->tvRating?->name,
            'sourceID' => $trackable->source_id !== null ? (int) $trackable->source_id : null,
            'countryOfOrigin' => $trackable->country_id,
            'isNSFW' => $trackable->is_nsfw !== null ? (bool) $trackable->is_nsfw : null,
            'scheduleDay' => $scheduleDay,
            'scheduleSeason' => $scheduleSeason,
            'episodeCount' => $episodeCount !== null ? (int) $episodeCount : null,
            'seasonCount' => $seasonCount !== null ? (int) $seasonCount : null,
            'firstAired' => $firstAired ? Carbon::parse($firstAired)->timestamp : null,
            'lastAired' => $lastAired ? Carbon::parse($lastAired)->timestamp : null,
        ];
    }

    /**
     * Returns a sort key derived from the title, lowercased with the leading English article stripped.
     *
     * @param null|string $title
     * @return null|string
     */
    private function normalizedSortTitle(?string $title): ?string
    {
        if ($title === null) {
            return null;
        }

        $normalized = mb_strtolower(trim($title));
        $normalized = preg_replace('/^(the|a|an)\s+/u', '', $normalized);

        return $normalized;
    }
}
