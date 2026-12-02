<?php

namespace App\Http\Controllers\API\v1;

use App\Enums\EpisodeFillerKind;
use App\Enums\ViewingSource;
use App\Events\ModelViewed;
use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\GetIndexRequest;
use App\Http\Requests\GetPaginatedRequest;
use App\Http\Requests\GetSeasonEpisodesRequest;
use App\Http\Requests\MarkSeasonAsWatchedRequest;
use App\Http\Resources\CharacterResourceIdentity;
use App\Http\Resources\EpisodeResourceIdentity;
use App\Http\Resources\SeasonResource;
use App\Models\Casting;
use App\Models\Episode;
use App\Models\Season;
use App\Services\EpisodeViewingService;
use App\Services\ScrobbleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

class SeasonController extends Controller
{
    /**
     * Returns the information for a season
     *
     * @param Request $request
     * @param Season  $season
     *
     * @return JsonResponse
     */
    public function details(Request $request, Season $season): JsonResponse
    {
        // Call the ModelViewed event
        ModelViewed::dispatch($season, $request->ip());

        $season->load([
            'anime' => function ($query) {
                $query->withoutGlobalScopes();
            },
            'media',
            'translation',
        ])
            ->loadCount(['episodes'])
            ->loadAvg([
                'episodesMediaStats as rating_average' => function ($query) {
                    $query->where('rating_average', '!=', 0);
                }
            ], 'rating_average');

        return JSONResult::success([
            'data' => SeasonResource::collection([$season]),
        ]);
    }

    /**
     * Returns detailed information of requested IDs.
     *
     * @param GetIndexRequest $request
     *
     * @return JsonResponse
     */
    public function views(GetIndexRequest $request): JsonResponse
    {
        $data = $request->validated();

        $season = Season::whereIn('public_id', $data['ids'] ?? []);
        $season->with([
            'anime' => function ($query) {
                $query->withoutGlobalScopes();
            },
            'media',
            'translation',
        ])
            ->withCount(['episodes'])
            ->withAvg([
                'episodesMediaStats as rating_average' => function ($query) {
                    $query->where('rating_average', '!=', 0);
                }
            ], 'rating_average');

        // Show the character details response
        return JSONResult::success([
            'data' => SeasonResource::collection($season->get()),
        ]);
    }

    /**
     * Returns the characters cast in a season's episodes.
     *
     * @param GetPaginatedRequest $request
     * @param Season              $season
     *
     * @return JsonResponse
     */
    public function characters(GetPaginatedRequest $request, Season $season): JsonResponse
    {
        $data = $request->validated();

        $characters = $season->episodeCharacters()
            ->cursorPaginate($data['limit'] ?? 25);

        $nextPageURL = str_replace($request->root(), '', $characters->nextPageUrl() ?? '');

        return JSONResult::success([
            'data' => CharacterResourceIdentity::collection($characters),
            'next' => empty($nextPageURL) ? null : $nextPageURL,
        ]);
    }

    /**
     * Returns the episodes for a season
     *
     * @param GetSeasonEpisodesRequest $request
     * @param Season                   $season
     *
     * @return JsonResponse
     */
    public function episodes(GetSeasonEpisodesRequest $request, Season $season)
    {
        $data = $request->validated();

        // Get the episodes
        $episodes = $season->episodes()
            ->select('public_id', 'number_total')
            ->orderBy('number_total');

        // Fillers
        if ($data['hide_fillers'] ?? false) {
            $episodes = $episodes->whereNotIn('filler_kind', [
                EpisodeFillerKind::Filler,
                EpisodeFillerKind::MixedCanonFiller,
            ]);
        }

        if (isset($data['character_id'])) {
            $episodes->whereIn(Episode::TABLE_NAME . '.id', $season->episodeCast()
                ->select('model_id')
                ->whereIn('casting_id', Casting::select('id')->where('character_id', '=', $data['character_id'])));
        }

        // Paginate
        $episodes = $episodes->cursorPaginate($data['limit'] ?? 25);

        // Get next page url minus domain
        $nextPageURL = str_replace($request->root(), '', $episodes->nextPageUrl() ?? '');

        return JSONResult::success([
            'data' => EpisodeResourceIdentity::collection($episodes),
            'next' => empty($nextPageURL) ? null : $nextPageURL,
        ]);
    }

    /**
     * Marks an episode as watched or not watched.
     *
     * @param MarkSeasonAsWatchedRequest $request
     * @param ScrobbleService            $scrobbleService
     * @param EpisodeViewingService      $viewingService
     * @param Season                     $season
     *
     * @return JsonResponse
     * @throws Throwable
     */
    public function watched(MarkSeasonAsWatchedRequest $request, ScrobbleService $scrobbleService, EpisodeViewingService $viewingService, Season $season): JsonResponse
    {
        $user = auth()->user();
        $episodeIDs = $season->episodes()->pluck('id');

        // Find if the user has watched the season
        $isAlreadyWatched = $user->hasWatchedSeason($season);

        if ($isAlreadyWatched) {
            $viewingService->markUnwatched($user, $episodeIDs);
        } else {
            // Marking watched implies tracking.
            $anime = $season->anime()->withoutGlobalScopes()
                ->select(['id'])
                ->first();
            $scrobbleService->ensureTracked($user, $anime);

            $viewingService->markWatched($user, $episodeIDs, ViewingSource::Manual());
        }

        return JSONResult::success([
            'data' => [
                'isWatched' => !$isAlreadyWatched,
            ],
        ]);
    }
}
