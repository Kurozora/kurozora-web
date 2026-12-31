<?php

namespace App\Http\Controllers\API\v1;

use App\Enums\SearchScope;
use App\Enums\SearchType;
use App\Events\ModelViewed;
use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\GetIndexRequest;
use App\Http\Requests\GetPaginatedRequest;
use App\Http\Requests\RateModelRequest;
use App\Http\Requests\SearchRequest;
use App\Http\Resources\AnimeResourceIdentity;
use App\Http\Resources\GameResourceIdentity;
use App\Http\Resources\LiteratureResourceIdentity;
use App\Http\Resources\LiveActionResourceIdentity;
use App\Http\Resources\MediaRatingResource;
use App\Http\Resources\MediaRatingResourceIdentity;
use App\Http\Resources\StudioResource;
use App\Http\Resources\StudioResourceIdentity;
use App\Models\Anime;
use App\Models\Game;
use App\Models\LiveAction;
use App\Models\Manga;
use App\Models\MediaRating;
use App\Models\Studio;
use App\Traits\Controller\WithCatalogCacheHeaders;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Redirector;
use Illuminate\Support\Facades\DB;

class StudioController extends Controller
{
    use WithCatalogCacheHeaders;

    /**
     * Returns the studios index.
     *
     * @param GetIndexRequest $request
     *
     * @return JsonResponse
     * @throws AuthenticationException
     * @throws BindingResolutionException
     */
    public function index(GetIndexRequest $request): JsonResponse
    {
        $data = $request->validated();

        if (isset($data['ids'])) {
            return $this->views($request);
        } else {
            // Override parameters
            $request->merge([
                'scope' => SearchScope::Kurozora,
                'types' => [
                    SearchType::Studios
                ]
            ]);

            // Convert request type
            $app = app();
            $searchRequest = SearchRequest::createFrom($request)
                ->setContainer($app) // Necessary or validation fails (validate on null)
                ->setRedirector($app->make(Redirector::class)); // Necessary or validation failure fails (422)
            $searchRequest->validateResolved(); // Necessary for preparing for validation

            return (new SearchController())
                ->index($searchRequest);
        }
    }

    /**
     * Shows studio details
     *
     * @param Request $request
     * @param Studio $studio
     * @return JsonResponse
     */
    public function details(Request $request, Studio $studio): JsonResponse
    {
        $includeInput = $request->input('include');
        $includes = is_string($includeInput) ? explode(',', $includeInput) : (is_array($includeInput) ? $includeInput : []);
        sort($includes);

        $fingerprint = [
            'kind' => 'studio',
            'publicId' => $studio->public_id,
            'updatedAt' => optional($studio->updated_at)->toIso8601String(),
            'locale' => app()->getLocale(),
            'tvRating' => (int) $request->attributes->get('tvRating', 4),
            'include' => $includes,
        ];

        $notModified = $this->returnIfNotModifiedCatalog($request, $fingerprint);
        if ($notModified !== null) {
            return $notModified;
        }

        // Call the ModelViewed event
        ModelViewed::dispatch($studio, $request->ip());

        $studio->load(['media', 'mediaStat', 'mediaRatings', 'predecessors', 'successor']);

        $includeArray = [];
        if ($includeInput = $request->input('include')) {
            if (is_string($includeInput)) {
                $includeInput = explode(',', $includeInput);
            }
            $includes = array_unique($includeInput);

            foreach ($includes as $include) {
                switch ($include) {
                    case 'shows':
                        $includeArray['anime'] = function ($query) {
                            $query->limit(Studio::MAXIMUM_RELATIONSHIPS_LIMIT);
                        };
                        break;
                    case 'literatures':
                        $includeArray['manga'] = function ($query) {
                            $query->limit(Studio::MAXIMUM_RELATIONSHIPS_LIMIT);
                        };
                        break;
                    case 'games':
                        $includeArray['games'] = function ($query) {
                            $query->limit(Studio::MAXIMUM_RELATIONSHIPS_LIMIT);
                        };
                        break;
                }
            }
        }
        $studio->loadMissing($includeArray);

        // Show studio details
        return JSONResult::success([
            'data' => StudioResource::collection([$studio])
        ])->withHeaders($this->catalogCacheHeaders($request, $fingerprint));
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

        $studio = Studio::whereIn('id', $data['ids'] ?? []);
        $studio->with(['media', 'mediaStat', 'mediaRatings', 'predecessors', 'successor']);

        $includeArray = [];
        if ($includeInput = $request->input('include')) {
            if (is_string($includeInput)) {
                $includeInput = explode(',', $includeInput);
            }
            $includes = array_unique($includeInput);

            foreach ($includes as $include) {
                switch ($include) {
                    case 'shows':
                        $includeArray['anime'] = function ($query) {
                            $query->limit(Studio::MAXIMUM_RELATIONSHIPS_LIMIT);
                        };
                        break;
                    case 'literatures':
                        $includeArray['manga'] = function ($query) {
                            $query->limit(Studio::MAXIMUM_RELATIONSHIPS_LIMIT);
                        };
                        break;
                    case 'games':
                        $includeArray['games'] = function ($query) {
                            $query->limit(Studio::MAXIMUM_RELATIONSHIPS_LIMIT);
                        };
                        break;
                }
            }
        }
        $studio->with($includeArray);

        // Show the character details response
        return JSONResult::success([
            'data' => StudioResource::collection($studio->get()),
        ]);
    }

    /**
     * Returns predecessors information of a Studio.
     *
     * @param GetPaginatedRequest $request
     * @param Studio $studio
     * @return JsonResponse
     */
    public function predecessors(GetPaginatedRequest $request, Studio $studio): JsonResponse
    {
        $data = $request->validated();

        // Get the anime
        $anime = $studio->predecessors()
            ->cursorPaginate($data['limit'] ?? 25);

        // Get next page url minus domain
        $nextPageURL = str_replace($request->root(), '', $anime->nextPageUrl() ?? '');

        return JSONResult::success([
            'data' => StudioResourceIdentity::collection($anime),
            'next' => empty($nextPageURL) ? null : $nextPageURL
        ]);
    }

    /**
     * Returns successors information of a Studio.
     *
     * @param GetPaginatedRequest $request
     * @param Studio $studio
     * @return JsonResponse
     */
    public function successors(GetPaginatedRequest $request, Studio $studio): JsonResponse
    {
        $data = $request->validated();

        // Get the anime
        $anime = $studio->successor()
            ->cursorPaginate($data['limit'] ?? 25);

        // Get next page url minus domain
        $nextPageURL = str_replace($request->root(), '', $anime->nextPageUrl() ?? '');

        return JSONResult::success([
            'data' => StudioResourceIdentity::collection($anime),
            'next' => empty($nextPageURL) ? null : $nextPageURL
        ]);
    }

    /**
     * Returns anime information of a Studio.
     *
     * @param GetPaginatedRequest $request
     * @param Studio $studio
     * @return JsonResponse
     */
    public function anime(GetPaginatedRequest $request, Studio $studio): JsonResponse
    {
        $data = $request->validated();

        // Get the anime
        $anime = $studio->anime()
            ->addSelect(DB::raw('COALESCE(' . Anime::TABLE_NAME . ".started_at, '0001-01-01') as started_sort"))
            ->orderBy('started_sort')
            ->orderBy(Anime::TABLE_NAME . '.id')
            ->cursorPaginate($data['limit'] ?? 25);

        // Get next page url minus domain
        $nextPageURL = str_replace($request->root(), '', $anime->nextPageUrl() ?? '');

        return JSONResult::success([
            'data' => AnimeResourceIdentity::collection($anime),
            'next' => empty($nextPageURL) ? null : $nextPageURL
        ]);
    }

    /**
     * Returns literatures information of a Studio.
     *
     * @param GetPaginatedRequest $request
     * @param Studio $studio
     * @return JsonResponse
     */
    public function literatures(GetPaginatedRequest $request, Studio $studio): JsonResponse
    {
        $data = $request->validated();

        // Get the literatures
        $literatures = $studio->manga()
            ->addSelect(DB::raw('COALESCE(' . Manga::TABLE_NAME . ".started_at, '0001-01-01') as started_sort"))
            ->orderBy('started_sort')
            ->orderBy(Manga::TABLE_NAME . '.id')
            ->cursorPaginate($data['limit'] ?? 25);

        // Get next page url minus domain
        $nextPageURL = str_replace($request->root(), '', $literatures->nextPageUrl() ?? '');

        return JSONResult::success([
            'data' => LiteratureResourceIdentity::collection($literatures),
            'next' => empty($nextPageURL) ? null : $nextPageURL
        ]);
    }

    /**
     * Returns games information of a Studio.
     *
     * @param GetPaginatedRequest $request
     * @param Studio $studio
     * @return JsonResponse
     */
    public function games(GetPaginatedRequest $request, Studio $studio): JsonResponse
    {
        $data = $request->validated();

        // Get the games
        $games = $studio->games()
            ->addSelect(DB::raw('COALESCE(' . Game::TABLE_NAME . ".published_at, '0001-01-01') as published_sort"))
            ->orderBy('published_sort')
            ->orderBy(Game::TABLE_NAME . '.id')
            ->cursorPaginate($data['limit'] ?? 25);

        // Get next page url minus domain
        $nextPageURL = str_replace($request->root(), '', $games->nextPageUrl() ?? '');

        return JSONResult::success([
            'data' => GameResourceIdentity::collection($games),
            'next' => empty($nextPageURL) ? null : $nextPageURL
        ]);
    }

    /**
     * Returns the live action titles of the studio.
     *
     * @param GetPaginatedRequest $request
     * @param Studio              $studio
     *
     * @return JsonResponse
     */
    public function liveActions(GetPaginatedRequest $request, Studio $studio): JsonResponse
    {
        $data = $request->validated();
        $liveActions = $studio->liveActions()
            ->addSelect(DB::raw('COALESCE(' . LiveAction::TABLE_NAME . ".started_at, '0001-01-01') as started_sort"))
            ->orderBy('started_sort')
            ->orderBy(LiveAction::TABLE_NAME . '.id')
            ->cursorPaginate($data['limit'] ?? 25);
        $nextPageURL = str_replace($request->root(), '', $liveActions->nextPageUrl() ?? '');

        return JSONResult::success([
            'data' => LiveActionResourceIdentity::collection($liveActions),
            'next' => empty($nextPageURL) ? null : $nextPageURL
        ]);
    }

    /**
     * Adds a rating for a studio item
     *
     * @param RateModelRequest $request
     * @param Studio           $studio
     *
     * @return JsonResponse
     */
    public function rate(RateModelRequest $request, Studio $studio): JsonResponse
    {
        $user = auth()->user();

        $data = $request->validated();
        $mediaRating = $user->rateMediaModel($studio, $data);

        return JSONResult::success([
            'data' => MediaRatingResourceIdentity::collection(array_filter([$mediaRating])),
        ]);
    }

    /**
     * Delete the user's media rating associated with the given model.
     *
     * @param Studio $studio
     *
     * @return JsonResponse
     */
    public function deleteRating(Studio $studio)
    {
        $mediaRating = auth()->user()->mediaRatings()
            ->where([
                ['model_id', '=', $studio->id],
                ['model_type', '=', $studio->getMorphClass()],
            ])
            ->first();

        $mediaRating?->delete();

        return JSONResult::success([
            'data' => MediaRatingResourceIdentity::collection(array_filter([$mediaRating])),
        ]);
    }

    /**
     * Returns the reviews of a studio.
     *
     * @param GetPaginatedRequest $request
     * @param Studio                  $studio
     *
     * @return JsonResponse
     */
    public function reviews(GetPaginatedRequest $request, Studio $studio): JsonResponse
    {
        $data = $request->validated();

        $reviews = $studio->mediaRatings()
            ->withoutTvRatings()
            ->with(array_merge([
                'user' => function ($query) {
                    $query->withProfileEagerLoad(auth()->user());
                },
            ], MediaRating::lockupEagerLoads(auth()->user())))
            ->where('description', '!=', null)
            ->forReading()
            ->cursorPaginate($data['limit'] ?? 25);

        // Get next page url minus domain
        $nextPageURL = str_replace($request->root(), '', $reviews->nextPageUrl() ?? '');

        return JSONResult::success([
            'data' => MediaRatingResource::collection($reviews),
            'next' => empty($nextPageURL) ? null : $nextPageURL,
        ]);
    }
}
