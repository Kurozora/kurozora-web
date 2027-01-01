<?php

namespace App\Http\Controllers\API\v1;

use App\Enums\BrowseSeasonKind;
use App\Enums\Language;
use App\Enums\SearchScope;
use App\Enums\SearchType;
use App\Events\ModelViewed;
use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\DeleteRatingRequest;
use App\Http\Requests\GetBrowseSeasonRequest;
use App\Http\Requests\GetCastRequest;
use App\Http\Requests\GetIndexRequest;
use App\Http\Requests\GetMediaSongsRequest;
use App\Http\Requests\GetPaginatedRequest;
use App\Http\Requests\RateModelRequest;
use App\Http\Requests\SearchRequest;
use App\Http\Resources\CharacterResourceIdentity;
use App\Http\Resources\LanguageResource;
use App\Http\Resources\LiveActionCastResourceIdentity;
use App\Http\Resources\LiveActionResource;
use App\Http\Resources\LiveActionResourceIdentity;
use App\Http\Resources\MediaLanguageResource;
use App\Http\Resources\MediaRatingResource;
use App\Http\Resources\MediaRatingResourceIdentity;
use App\Http\Resources\MediaRelatedResource;
use App\Http\Resources\MediaSongResource;
use App\Http\Resources\MediaStaffResource;
use App\Http\Resources\StudioResource;
use App\Models\LiveAction;
use App\Models\MediaRating;
use App\Models\MediaRelation;
use App\Services\LibraryService;
use App\Traits\Controller\WithCatalogCacheHeaders;
use BenSampo\Enum\Exceptions\InvalidEnumKeyException;
use Exception;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Contracts\Pagination\CursorPaginator as CursorPaginatorContract;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\CursorPaginator;
use Illuminate\Routing\Redirector;

class LiveActionController extends Controller
{
    use WithCatalogCacheHeaders;

    /**
     * Returns the live action index.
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
            $liveActions = LiveAction::whereIn('id', $data['ids'])
                ->withResourceRelations(auth()->user())
                ->get();

            return JSONResult::success([
                'data' => LiveActionResource::collection($liveActions),
            ]);
        }

        $request->merge([
            'scope' => SearchScope::Kurozora,
            'types' => [SearchType::LiveAction],
        ]);

        $app = app();
        $searchRequest = SearchRequest::createFrom($request)
            ->setContainer($app)
            ->setRedirector($app->make(Redirector::class));
        $searchRequest->validateResolved();

        return (new SearchController())
            ->index($searchRequest);
    }

    /**
     * Returns detailed information of a live action.
     *
     * @param Request    $request
     * @param LiveAction $liveAction
     *
     * @return JsonResponse
     */
    public function view(Request $request, LiveAction $liveAction): JsonResponse
    {
        $fingerprint = [
            'kind' => 'live-action',
            'id' => $liveAction->id,
            'updatedAt' => $liveAction->updated_at?->toIso8601String(),
            'locale' => app()->getLocale(),
            'tvRating' => (int) $request->attributes->get('tvRating', 4),
        ];

        $notModified = $this->returnIfNotModifiedCatalog($request, $fingerprint);
        if ($notModified !== null) {
            return $notModified;
        }

        ModelViewed::dispatch($liveAction, $request->ip());

        $liveAction = LiveAction::withoutGlobalScopes()
            ->withResourceRelations(auth()->user())
            ->with(['mediaProviders.provider.media'])
            ->findOrFail($liveAction->id);

        return JSONResult::success([
            'data' => LiveActionResource::collection([$liveAction]),
        ])->withHeaders($this->catalogCacheHeaders($request, $fingerprint));
    }

    /**
     * Returns the live action of a season.
     *
     * @param GetBrowseSeasonRequest $request
     *
     * @return JsonResponse
     * @throws InvalidEnumKeyException|BindingResolutionException|ConnectionException
     */
    public function browseSeason(GetBrowseSeasonRequest $request): JsonResponse
    {
        $request->merge([
            'kind' => BrowseSeasonKind::LiveAction,
        ]);

        $app = app();
        $getBrowseSeasonRequest = GetBrowseSeasonRequest::createFrom($request)
            ->setContainer($app)
            ->setRedirector($app->make(Redirector::class));
        $getBrowseSeasonRequest->validateResolved();

        return (new BrowseSeasonController())
            ->view($getBrowseSeasonRequest);
    }

    /**
     * Returns the upcoming live action.
     *
     * @param GetPaginatedRequest $request
     *
     * @return JsonResponse
     */
    public function upcoming(GetPaginatedRequest $request): JsonResponse
    {
        $data = $request->validated();
        $liveActions = LiveAction::upcoming(-1, nsfwAllowed: true)
            ->cursorPaginate($data['limit'] ?? 25);

        return JSONResult::success([
            'data' => LiveActionResourceIdentity::collection($liveActions),
            'next' => $this->nextPage($request, $liveActions),
        ]);
    }

    /**
     * Returns the characters of a live action.
     *
     * @param GetPaginatedRequest $request
     * @param LiveAction          $liveAction
     *
     * @return JsonResponse
     */
    public function characters(GetPaginatedRequest $request, LiveAction $liveAction): JsonResponse
    {
        $data = $request->validated();
        $characters = $liveAction->characters()
            ->cursorPaginate($data['limit'] ?? 25);

        return JSONResult::success([
            'data' => CharacterResourceIdentity::collection($characters),
            'next' => $this->nextPage($request, $characters),
        ]);
    }

    /**
     * Returns the languages a live action is available in.
     *
     * @param GetPaginatedRequest $request
     * @param LiveAction          $liveAction
     *
     * @return JsonResponse
     */
    public function languages(GetPaginatedRequest $request, LiveAction $liveAction): JsonResponse
    {
        $data = $request->validated();
        $mediaLanguages = $liveAction->mediaLanguages()
            ->with(['model'])
            ->cursorPaginate($data['limit'] ?? 25);

        return JSONResult::success([
            'data' => MediaLanguageResource::collection($mediaLanguages),
            'next' => $this->nextPage($request, $mediaLanguages),
        ]);
    }

    /**
     * Returns the cast of a live action.
     *
     * @param GetCastRequest $request
     * @param LiveAction     $liveAction
     *
     * @return JsonResponse
     */
    public function cast(GetCastRequest $request, LiveAction $liveAction): JsonResponse
    {
        $data = $request->validated();
        $cast = $liveAction->castIn(Language::fromCode($data['language'] ?? null))
            ->cursorPaginate($data['limit'] ?? 25)
            ->appends($data);

        return JSONResult::success([
            'data' => LiveActionCastResourceIdentity::collection($cast),
            'next' => $this->nextPage($request, $cast),
        ]);
    }

    /**
     * Returns the languages of the cast of a live action.
     *
     * @param LiveAction $liveAction
     *
     * @return JsonResponse
     */
    public function castLanguages(LiveAction $liveAction): JsonResponse
    {
        return JSONResult::success([
            'data' => LanguageResource::collection($liveAction->castLanguages()),
        ]);
    }

    /**
     * Returns the anime related to a live action.
     *
     * @param GetPaginatedRequest $request
     * @param LiveAction          $liveAction
     *
     * @return JsonResponse
     */
    public function relatedShows(GetPaginatedRequest $request, LiveAction $liveAction): JsonResponse
    {
        return $this->related($request, $liveAction, $liveAction->animeRelations(), true);
    }

    /**
     * Returns the manga related to a live action.
     *
     * @param GetPaginatedRequest $request
     * @param LiveAction          $liveAction
     *
     * @return JsonResponse
     */
    public function relatedLiteratures(GetPaginatedRequest $request, LiveAction $liveAction): JsonResponse
    {
        return $this->related($request, $liveAction, $liveAction->mangaRelations());
    }

    /**
     * Returns the games related to a live action.
     *
     * @param GetPaginatedRequest $request
     * @param LiveAction          $liveAction
     *
     * @return JsonResponse
     */
    public function relatedGames(GetPaginatedRequest $request, LiveAction $liveAction): JsonResponse
    {
        return $this->related($request, $liveAction, $liveAction->gameRelations());
    }

    /**
     * Returns the songs of a live action.
     *
     * @param GetMediaSongsRequest $request
     * @param LiveAction           $liveAction
     *
     * @return JsonResponse
     */
    public function songs(GetMediaSongsRequest $request, LiveAction $liveAction): JsonResponse
    {
        $data = $request->validated();
        $limit = ($data['limit'] ?? -1) == -1 ? 150 : $data['limit'];
        $liveAction = LiveAction::withoutGlobalScopes()
            ->withResourceRelations(auth()->user())
            ->findOrFail($liveAction->id);
        $mediaSongs = $liveAction->mediaSongs()
            ->with(['song' => fn ($query) => $query->with(['media', 'mediaStat', 'translation'])])
            ->cursorPaginate($limit);
        $mediaSongs->each(fn ($mediaSong) => $mediaSong->setRelation('model', $liveAction));

        return JSONResult::success([
            'data' => MediaSongResource::collection($mediaSongs),
            'next' => $this->nextPage($request, $mediaSongs),
        ]);
    }

    /**
     * Returns the staff of a live action.
     *
     * @param GetPaginatedRequest $request
     * @param LiveAction          $liveAction
     *
     * @return JsonResponse
     */
    public function staff(GetPaginatedRequest $request, LiveAction $liveAction): JsonResponse
    {
        $data = $request->validated();
        $staff = $liveAction->mediaStaff()
            ->with([
                'person' => function ($query) {
                    $query->with(['media', 'mediaStat'])
                        ->when(auth()->user(), function ($query, $user) {
                            $query->with(['mediaRatings' => fn ($query) => $query->where('user_id', '=', $user->id)]);
                        });
                },
            ])
            ->cursorPaginate($data['limit'] ?? 25);
        $staff->each(fn ($mediaStaff) => $mediaStaff->setRelation('model', $liveAction));

        return JSONResult::success([
            'data' => MediaStaffResource::collection($staff),
            'next' => $this->nextPage($request, $staff),
        ]);
    }

    /**
     * Returns the studios of a live action.
     *
     * @param GetPaginatedRequest $request
     * @param LiveAction          $liveAction
     *
     * @return JsonResponse
     */
    public function studios(GetPaginatedRequest $request, LiveAction $liveAction): JsonResponse
    {
        $data = $request->validated();
        $studios = $liveAction->studios()
            ->with(['media', 'mediaStat', 'successor', 'predecessors'])
            ->when(auth()->user(), function ($query, $user) {
                $query->with(['mediaRatings' => fn ($query) => $query->where('user_id', '=', $user->id)]);
            })
            ->cursorPaginate($data['limit'] ?? 25);

        return JSONResult::success([
            'data' => StudioResource::collection($studios),
            'next' => $this->nextPage($request, $studios),
        ]);
    }

    /**
     * Returns more live action made by the same studio.
     *
     * @param GetPaginatedRequest $request
     * @param LiveAction          $liveAction
     *
     * @return JsonResponse
     */
    public function moreByStudio(GetPaginatedRequest $request, LiveAction $liveAction): JsonResponse
    {
        $data = $request->validated();
        $limit = $data['limit'] ?? 25;
        $studio = $liveAction->studios()->firstWhere('is_studio', '=', true) ?? $liveAction->studios()->first();
        $liveActions = $studio === null
            ? new CursorPaginator(collect(), $limit)
            : $studio->liveActions()
                ->where('model_id', '!=', $liveAction->id)
                ->cursorPaginate($limit);

        return JSONResult::success([
            'data' => LiveActionResourceIdentity::collection($liveActions),
            'next' => $this->nextPage($request, $liveActions),
        ]);
    }

    /**
     * Rates a live action.
     *
     * @param RateModelRequest $request
     * @param LibraryService   $libraryService
     * @param LiveAction       $liveAction
     *
     * @return JsonResponse
     * @throws AuthorizationException
     * @throws Exception
     */
    public function rate(RateModelRequest $request, LibraryService $libraryService, LiveAction $liveAction): JsonResponse
    {
        $user = auth()->user();
        $restriction = $liveAction->ratingRestrictionFor($user);

        if ($restriction !== null) {
            throw new AuthorizationException($restriction);
        }

        $mediaRating = $libraryService->rate($user, $liveAction, $request->validated(), $request->editedAt());

        return JSONResult::success([
            'data' => MediaRatingResourceIdentity::collection(array_filter([$mediaRating])),
        ]);
    }

    /**
     * Deletes the user's rating of a live action.
     *
     * @param DeleteRatingRequest $request
     * @param LibraryService      $libraryService
     * @param LiveAction          $liveAction
     *
     * @return JsonResponse
     */
    public function deleteRating(DeleteRatingRequest $request, LibraryService $libraryService, LiveAction $liveAction): JsonResponse
    {
        $mediaRating = $libraryService->removeRating(auth()->user(), $liveAction, $request->editedAt());

        return JSONResult::success([
            'data' => MediaRatingResourceIdentity::collection(array_filter([$mediaRating])),
        ]);
    }

    /**
     * Returns the reviews of a live action.
     *
     * @param GetPaginatedRequest $request
     * @param LiveAction          $liveAction
     *
     * @return JsonResponse
     */
    public function reviews(GetPaginatedRequest $request, LiveAction $liveAction): JsonResponse
    {
        $data = $request->validated();
        $reviews = $liveAction->mediaRatings()
            ->withoutTvRatings()
            ->with([
                'user' => fn ($query) => $query->withProfileEagerLoad(auth()->user()),
                ...MediaRating::lockupEagerLoads(auth()->user()),
            ])
            ->where('description', '!=', null)
            ->forReading()
            ->cursorPaginate($data['limit'] ?? 25);

        return JSONResult::success([
            'data' => MediaRatingResource::collection($reviews),
            'next' => $this->nextPage($request, $reviews),
        ]);
    }

    /**
     * Returns the titles of a relation of a live action.
     *
     * @param GetPaginatedRequest $request
     * @param LiveAction          $liveAction
     * @param MorphMany           $relations
     * @param bool                $areAnime
     *
     * @return JsonResponse
     */
    private function related(GetPaginatedRequest $request, LiveAction $liveAction, MorphMany $relations, bool $areAnime = false): JsonResponse
    {
        $data = $request->validated();
        $user = auth()->user();
        $relatedTitles = $relations
            ->with(['related' => function ($query) use ($liveAction, $areAnime, $user) {
                $liveAction->viewableViaParent($query)
                    ->with(['genres', 'mediaLanguages', 'media', 'mediaStat', 'studios', 'themes', 'translation'])
                    ->when($areAnime, fn ($query) => $query->with(['latestAiredEpisode', 'nextEpisode']))
                    ->withDistinctCount('mediaLanguages as supported_languages_count', 'language_id')
                    ->when($user, function ($query) use ($areAnime, $user) {
                        $ofUser = fn ($query) => $query->where('user_id', '=', $user->id);

                        $query->with(['mediaRatings' => $ofUser, 'library' => $ofUser])
                            ->withExists([
                                'favoriters as isFavorited' => $ofUser,
                                ...($areAnime ? ['reminderers as isReminded' => $ofUser] : []),
                            ]);
                    });
            }])
            ->orderBy(MediaRelation::TABLE_NAME . '.id')
            ->cursorPaginate($data['limit'] ?? 25);

        return JSONResult::success([
            'data' => MediaRelatedResource::collection($relatedTitles),
            'next' => $this->nextPage($request, $relatedTitles),
        ]);
    }

    /**
     * Returns the path of the next page.
     *
     * @param Request                 $request
     * @param CursorPaginatorContract $paginator
     *
     * @return string|null
     */
    private function nextPage(Request $request, CursorPaginatorContract $paginator): ?string
    {
        $nextPageURL = str_replace($request->root(), '', $paginator->nextPageUrl() ?? '');

        return $nextPageURL === '' ? null : $nextPageURL;
    }
}
