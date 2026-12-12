<?php

namespace App\Http\Controllers\API\v1;

use App\Enums\ViewingDatePrecision;
use App\Enums\ViewingSource;
use App\Enums\WatchedKind;
use App\Enums\WatchState;
use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\CreateUserWatchedEpisodesRequest;
use App\Http\Requests\DeleteUserWatchedEpisodesRequest;
use App\Http\Requests\GetUserWatchedEpisodesRequest;
use App\Http\Requests\GetWatchedOverlayRequest;
use App\Http\Requests\UpdateEpisodesWatchStatusRequest;
use App\Http\Requests\UpdateUserWatchedEpisodesRequest;
use App\Http\Resources\EpisodeResourceIdentity;
use App\Http\Resources\UserWatchedEpisodeResource;
use App\Models\Anime;
use App\Models\Episode;
use App\Models\Season;
use App\Models\User;
use App\Models\UserWatchedEpisode;
use App\Services\EpisodeViewingService;
use App\Services\ScrobbleService;
use App\Traits\Controller\WithStateVersionETag;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Throwable;

class UserWatchedEpisodeController extends Controller
{
    use WithStateVersionETag;

    /**
     * Returns the user's watched-state Resources for the requested episode public IDs.
     *
     * @param GetWatchedOverlayRequest $request
     * @param User                     $user
     *
     * @return JsonResponse
     *
     * @throws AuthorizationException
     */
    public function overlay(GetWatchedOverlayRequest $request, User $user): JsonResponse
    {
        if (auth()->id() !== $user->id) {
            throw new AuthorizationException(__('Watched state is currently visible only to its owner.'));
        }

        $data = $request->validated();
        $publicIds = array_values(array_unique($data['ids']));
        sort($publicIds);

        $fingerprint = [
            'kind' => WatchedKind::Episode,
            'ids' => $publicIds,
        ];
        $notModified = $this->returnIfNotModified($request, $user, $fingerprint);
        if ($notModified !== null) {
            return $notModified;
        }
        $etag = $this->stateVersionETag($user, $fingerprint);

        // Resolve episode public IDs to numeric IDs without hydrating Episode models.
        $idToPublicId = DB::table(Episode::TABLE_NAME)
            ->whereIn('public_id', $publicIds)
            ->pluck('public_id', 'id');

        $entries = [];

        if ($idToPublicId->isNotEmpty()) {
            DB::table(UserWatchedEpisode::TABLE_NAME)
                ->where('user_id', '=', $user->id)
                ->whereIn('episode_id', $idToPublicId->keys())
                ->select(['episode_id', 'state', 'progress', 'position', 'completed_at', 'date_precision'])
                ->get()
                ->groupBy('episode_id')
                ->each(function ($rows, $episodeID) use (&$entries, $idToPublicId) {
                    $publicId = $idToPublicId->get($episodeID);

                    if ($publicId === null) {
                        return;
                    }

                    // An episode reports one entry, however many times it was watched.
                    $viewings = $rows->whereNotNull('completed_at');
                    $datedViewings = $viewings->where('date_precision', '!=', ViewingDatePrecision::Unknown);
                    $firstWatchedAt = ($datedViewings->isNotEmpty() ? $datedViewings : $viewings)->min('completed_at');
                    $play = $viewings->isEmpty() ? $rows->first() : null;

                    $entries[] = [
                        'attributes' => [
                            'rewatchCount' => max($viewings->count() - 1, 0),
                            'watchedAt' => $firstWatchedAt ? Carbon::parse($firstWatchedAt)->timestamp : null,
                            'state' => $play === null ? WatchState::Completed : (int) $play->state,
                            'progress' => $play === null ? 100 : (int) $play->progress,
                            'position' => $play?->position !== null ? (int) $play->position : null,
                            'isCompleted' => $play === null,
                        ],
                        'relationships' => [
                            'episodes' => [
                                'data' => EpisodeResourceIdentity::collection([$publicId]),
                            ],
                        ],
                    ];
                });
        }

        return JSONResult::success([
            'data' => $entries,
        ])->withHeaders($this->stateVersionHeaders($etag, $user));
    }

    /**
     * Returns the signed-in user's viewings, newest first.
     *
     * @param GetUserWatchedEpisodesRequest $request
     *
     * @return JsonResponse
     */
    public function index(GetUserWatchedEpisodesRequest $request): JsonResponse
    {
        $data = $request->validated();
        $publicIDs = $data['model_ids'] ?? (isset($data['model_id']) ? [$data['model_id']] : []);
        $viewings = $this->viewingsQuery(auth()->user(), empty($publicIDs) ? null : $this->episodeIDs($publicIDs))
            ->when(isset($data['date_precision']), fn ($query) => $query->where('date_precision', '=', $data['date_precision']))
            ->cursorPaginate($data['limit'] ?? 25)
            ->appends($data);
        $nextPageURL = str_replace($request->root(), '', $viewings->nextPageUrl() ?? '');

        return JSONResult::success([
            'data' => UserWatchedEpisodeResource::collection($viewings),
            'next' => empty($nextPageURL) ? null : $nextPageURL,
        ]);
    }

    /**
     * Adds viewings to the given episodes.
     *
     * @param CreateUserWatchedEpisodesRequest $request
     * @param EpisodeViewingService            $viewingService
     * @param ScrobbleService                  $scrobbleService
     *
     * @return JsonResponse
     * @throws Throwable
     */
    public function create(CreateUserWatchedEpisodesRequest $request, EpisodeViewingService $viewingService, ScrobbleService $scrobbleService): JsonResponse
    {
        $data = $request->validated();
        $user = auth()->user();
        $episodes = Episode::withoutGlobalScopes()
            ->whereIn('public_id', $data['model_ids'] ?? [$data['model_id']])
            ->get();
        $precision = ViewingDatePrecision::fromValue((int) $data['date_precision']);
        $completedAt = $this->viewingMoment($user, $precision, $data['watched_at'] ?? null);

        $this->ensureTracked($user, $episodes->pluck('id'), $scrobbleService);

        $user->withSingleStateBump(function () use ($user, $episodes, $viewingService, $precision, $completedAt, $data) {
            foreach ($episodes as $episode) {
                $viewingService->addViewings($user, $episode, ViewingSource::Manual(), $precision, $completedAt, (int) ($data['times'] ?? 1));
            }
        });

        return $this->viewingsResponse($user, $episodes->pluck('id'));
    }

    /**
     * Changes the date of the given viewings.
     *
     * @param UpdateUserWatchedEpisodesRequest $request
     * @param EpisodeViewingService            $viewingService
     *
     * @return JsonResponse
     * @throws Throwable
     */
    public function update(UpdateUserWatchedEpisodesRequest $request, EpisodeViewingService $viewingService): JsonResponse
    {
        $data = $request->validated();
        $user = auth()->user();
        $viewings = $user->userWatchedEpisodes()
            ->completed()
            ->whereIn('id', $data['ids'] ?? [$data['id']])
            ->get();
        $precision = ViewingDatePrecision::fromValue((int) $data['date_precision']);
        $completedAt = $this->viewingMoment($user, $precision, $data['watched_at'] ?? null);

        $user->withSingleStateBump(function () use ($user, $viewings, $viewingService, $precision, $completedAt) {
            foreach ($viewings as $viewing) {
                $viewingService->updateViewing($user, $viewing, $precision, $completedAt);
            }
        });

        return $this->viewingsResponse($user, $viewings->pluck('episode_id'));
    }

    /**
     * Removes the given viewings.
     *
     * @param DeleteUserWatchedEpisodesRequest $request
     * @param EpisodeViewingService            $viewingService
     *
     * @return JsonResponse
     * @throws Throwable
     */
    public function delete(DeleteUserWatchedEpisodesRequest $request, EpisodeViewingService $viewingService): JsonResponse
    {
        $data = $request->validated();
        $user = auth()->user();
        $viewings = $user->userWatchedEpisodes()
            ->completed()
            ->whereIn('id', $data['ids'] ?? [$data['id']])
            ->get();

        $user->withSingleStateBump(function () use ($user, $viewings, $viewingService) {
            foreach ($viewings as $viewing) {
                $viewingService->removeViewing($user, $viewing);
            }
        });

        return $this->viewingsResponse($user, $viewings->pluck('episode_id'));
    }

    /**
     * Marks the given episodes as watched or unwatched.
     *
     * @param UpdateEpisodesWatchStatusRequest $request
     * @param EpisodeViewingService            $viewingService
     * @param ScrobbleService                  $scrobbleService
     *
     * @return JsonResponse
     * @throws Throwable
     */
    public function watched(UpdateEpisodesWatchStatusRequest $request, EpisodeViewingService $viewingService, ScrobbleService $scrobbleService): JsonResponse
    {
        $data = $request->validated();
        $user = auth()->user();
        $publicIDs = $data['model_ids'] ?? [$data['model_id']];
        $episodeIDs = $this->episodeIDs($publicIDs);
        $isWatched = (bool) $data['is_watched'];

        if ($isWatched) {
            $this->ensureTracked($user, $episodeIDs, $scrobbleService);
            $viewingService->markWatched($user, $episodeIDs, ViewingSource::Manual());
        } else {
            $viewingService->markUnwatched($user, $episodeIDs);
        }

        return JSONResult::success([
            'data' => [
                'attributes' => [
                    'isWatched' => $isWatched,
                ],
                'relationships' => [
                    'episodes' => [
                        'data' => EpisodeResourceIdentity::collection($publicIDs),
                    ],
                ],
            ],
        ]);
    }

    /**
     * Returns the IDs of the episodes with the given public IDs.
     *
     * @param array $publicIDs
     *
     * @return Collection
     */
    protected function episodeIDs(array $publicIDs): Collection
    {
        return Episode::withoutGlobalScopes()
            ->whereIn('public_id', $publicIDs)
            ->pluck('id');
    }

    /**
     * Returns the query of the user's viewings, newest first.
     *
     * @param User            $user
     * @param Collection|null $episodeIDs
     *
     * @return HasMany
     */
    protected function viewingsQuery(User $user, ?Collection $episodeIDs): HasMany
    {
        return $user->userWatchedEpisodes()
            ->completed()
            ->when($episodeIDs !== null, fn ($query) => $query->whereIn('episode_id', $episodeIDs))
            ->with(['episode' => fn ($query) => $query->withoutGlobalScopes()->select(['id', 'public_id'])])
            ->orderByDesc('completed_at')
            ->orderByDesc('id');
    }

    /**
     * Returns the current viewings of the given episodes.
     *
     * @param User       $user
     * @param Collection $episodeIDs
     *
     * @return JsonResponse
     */
    protected function viewingsResponse(User $user, Collection $episodeIDs): JsonResponse
    {
        return JSONResult::success([
            'data' => UserWatchedEpisodeResource::collection($this->viewingsQuery($user, $episodeIDs->unique()->values())->get()),
        ]);
    }

    /**
     * Returns the moment a viewing happened for the given precision.
     *
     * @param User                 $user
     * @param ViewingDatePrecision $precision
     * @param int|null             $watchedAt
     *
     * @return Carbon|null
     */
    protected function viewingMoment(User $user, ViewingDatePrecision $precision, ?int $watchedAt): ?Carbon
    {
        if ($precision->is(ViewingDatePrecision::Unknown) || $watchedAt === null) {
            return $precision->is(ViewingDatePrecision::Exact) ? now() : null;
        }

        $moment = Carbon::createFromTimestamp($watchedAt);

        // A day without a time is stored at noon so it stays the same day in every timezone.
        return $precision->is(ViewingDatePrecision::Day)
            ? Carbon::createFromFormat('Y-m-d', $moment->setTimezone($user->timezone ?: 'UTC')->toDateString(), 'UTC')->setTime(12, 0)
            : $moment;
    }

    /**
     * Tracks the anime of the given episodes before they get viewings.
     *
     * @param User            $user
     * @param Collection      $episodeIDs
     * @param ScrobbleService $scrobbleService
     *
     * @return void
     */
    protected function ensureTracked(User $user, Collection $episodeIDs, ScrobbleService $scrobbleService): void
    {
        Anime::withoutGlobalScopes()
            ->whereIn('id', Season::withoutGlobalScopes()
                ->whereIn('id', Episode::withoutGlobalScopes()->whereIn('id', $episodeIDs)->select('season_id'))
                ->select('anime_id'))
            ->select([Anime::TABLE_NAME . '.id'])
            ->get()
            ->each(fn (Anime $anime) => $scrobbleService->ensureTracked($user, $anime));
    }
}
