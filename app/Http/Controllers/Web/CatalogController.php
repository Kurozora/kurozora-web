<?php

namespace App\Http\Controllers\Web;

use App\Enums\AdaptedAnimeFilter;
use App\Enums\TrailerSort;
use App\Enums\UserLibraryKind;
use App\Http\Controllers\Controller;
use App\Http\Requests\GetSearchIndexRequest;
use App\Services\TitleBrowseService;
use App\Support\SearchCriteria;
use App\Support\SearchIndex;
use App\Traits\Controller\QueriesTrailers;
use App\Traits\Controller\ResolvesKind;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CatalogController extends Controller
{
    use QueriesTrailers;
    use ResolvesKind;

    /**
     * Show the catalog of a kind.
     *
     * @param GetSearchIndexRequest $request
     * @param int                   $kind
     *
     * @return Application|Factory|View
     */
    public function index(GetSearchIndexRequest $request, int $kind): Application|Factory|View
    {
        $modelClass = $this->modelClass($kind);
        $searchTypes = $this->mediaTypes($kind);

        $criteria = SearchCriteria::fromRequest(
            $request,
            filters: $modelClass::webSearchFilters(),
            orders: $modelClass::webSearchOrders(),
            searchTypes: $searchTypes,
        );

        $copy = match ($kind) {
            UserLibraryKind::Anime => [
                'heading' => __('Anime'),
                'description' => __('Browse all anime on :x. Join the :x community and create your anime, manga and game list. Discover songs, episodes and read reviews and news!', ['x' => config('app.name')]),
                'canonicalUrl' => route('anime.index'),
                'randomUrl' => route('random.anime'),
                'randomLabel' => 'random anime',
                'newEntryUrl' => route('contributions.create.anime'),
                'newEntryLabel' => __('Suggest a New Anime'),
                'adaptedUrl' => null,
                'trailersUrl' => route('anime.trailers'),
                'emptyImage' => 'empty_anime_library.webp',
                'emptyHeading' => __('Anime Not Found'),
                'emptyDescription' => __('No anime found with the selected criteria.'),
            ],
            UserLibraryKind::Manga => [
                'heading' => __('Manga'),
                'description' => __('Browse all manga on :x. Join the :x community and create your anime, manga and game list. Discover songs, episodes and read reviews and news!', ['x' => config('app.name')]),
                'canonicalUrl' => route('manga.index'),
                'randomUrl' => route('random.manga'),
                'randomLabel' => 'random manga',
                'newEntryUrl' => route('contributions.create.manga'),
                'newEntryLabel' => __('Suggest a New Manga'),
                'adaptedUrl' => route('manga.adapted'),
                'trailersUrl' => null,
                'emptyImage' => 'empty_manga_library.webp',
                'emptyHeading' => __('Manga Not Found'),
                'emptyDescription' => __('No manga found with the selected criteria.'),
            ],
            UserLibraryKind::Novel => [
                'heading' => __('Novels'),
                'description' => __('Browse all light novels and novels on :x. Join the :x community and create your anime, manga and game list. Discover songs, episodes and read reviews and news!', ['x' => config('app.name')]),
                'canonicalUrl' => route('novels.index'),
                'randomUrl' => route('random.novels'),
                'randomLabel' => 'random novel',
                'newEntryUrl' => route('contributions.create.manga'),
                'newEntryLabel' => __('Suggest a New Novel'),
                'adaptedUrl' => route('novels.adapted'),
                'trailersUrl' => null,
                'emptyImage' => 'empty_novel_library.webp',
                'emptyHeading' => __('Novels Not Found'),
                'emptyDescription' => __('No novels found with the selected criteria.'),
            ],
            UserLibraryKind::Game => [
                'heading' => __('Games'),
                'description' => __('Browse all games on :x. Join the :x community and create your anime, manga and game list. Discover songs, episodes and read reviews and news!', ['x' => config('app.name')]),
                'canonicalUrl' => route('games.index'),
                'randomUrl' => route('random.games'),
                'randomLabel' => 'random game',
                'newEntryUrl' => route('contributions.create.games'),
                'newEntryLabel' => __('Suggest a New Game'),
                'adaptedUrl' => route('games.adapted'),
                'trailersUrl' => route('games.trailers'),
                'emptyImage' => 'empty_game_library.webp',
                'emptyHeading' => __('Games Not Found'),
                'emptyDescription' => __('No games found with the selected criteria.'),
            ],
            UserLibraryKind::LiveAction => [
                'heading' => __('Live Action'),
                'description' => __('Browse live action shows and movies based on anime and manga on :x. Track what you watch, rate it and read reviews.', ['x' => config('app.name')]),
                'canonicalUrl' => route('live-action.index'),
                'randomUrl' => route('random.live-action'),
                'randomLabel' => 'random live action',
                'newEntryUrl' => route('contributions.create.live-action'),
                'newEntryLabel' => __('Suggest a New Live Action'),
                'adaptedUrl' => null,
                'trailersUrl' => route('live-action.trailers'),
                'emptyImage' => 'empty_live_action_library.webp',
                'emptyHeading' => __('Live Action Not Found'),
                'emptyDescription' => __('No live action titles found with the selected criteria.'),
            ],
        };

        return view('catalog.index', $copy + [
            'kind' => $kind,
            'model' => $modelClass,
            'criteria' => $criteria,
            'query' => $request->safe()->except('page'),
            'searchTypes' => $searchTypes,
            'parameters' => [
                'kind' => $kind,
            ],
        ]);
    }

    /**
     * Show the titles of a kind adapted to anime.
     *
     * @param GetSearchIndexRequest $request
     * @param int                   $kind
     *
     * @return Application|Factory|View
     */
    public function adapted(GetSearchIndexRequest $request, int $kind): Application|Factory|View
    {
        $modelClass = $this->modelClass($kind);
        $adaptation = $this->adaptationFilter($request);
        $searchTypes = $this->mediaTypes($kind);

        $criteria = SearchCriteria::fromRequest(
            $request,
            filters: $modelClass::webSearchFilters(),
            orders: $modelClass::webSearchOrders(),
            searchTypes: $searchTypes,
        );

        $defaultAdaptation = strtolower(AdaptedAnimeFilter::getKey(AdaptedAnimeFilter::Airing));
        $selectedAdaptation = strtolower(AdaptedAnimeFilter::getKey($adaptation->value));

        $copy = match ($kind) {
            UserLibraryKind::Game => [
                'heading' => __('Games Adapted to Anime'),
                'description' => __('Discover games with anime adaptations airing now or slated to premiere on :x.', ['x' => config('app.name')]),
                'canonicalUrl' => route('games.adapted'),
                'randomUrl' => route('games.adapted.random'),
                'randomLabel' => 'random game',
                'parentUrl' => route('games.index'),
                'parentLabel' => __('Games'),
                'emptyImage' => 'empty_game_library.webp',
                'emptyHeading' => __('Games Not Found'),
                'emptyDescription' => __('No games found with the selected criteria.'),
                'dimStorageKey' => 'adapted-dim-library',
            ],
            UserLibraryKind::Novel => [
                'heading' => __('Novels Adapted to Anime'),
                'description' => __('Discover light novels and novels with anime adaptations airing now or slated to premiere on :x.', ['x' => config('app.name')]),
                'canonicalUrl' => route('novels.adapted'),
                'randomUrl' => route('novels.adapted.random'),
                'randomLabel' => 'random novel',
                'parentUrl' => route('novels.index'),
                'parentLabel' => __('Novels'),
                'emptyImage' => 'empty_novel_library.webp',
                'emptyHeading' => __('Novels Not Found'),
                'emptyDescription' => __('No novels found with the selected criteria.'),
                'dimStorageKey' => 'adapted-dim-library',
            ],
            default => [
                'heading' => __('Manga Adapted to Anime'),
                'description' => __('Discover manga with anime adaptations airing now or slated to premiere on :x.', ['x' => config('app.name')]),
                'canonicalUrl' => route('manga.adapted'),
                'randomUrl' => route('manga.adapted.random'),
                'randomLabel' => 'random manga',
                'parentUrl' => route('manga.index'),
                'parentLabel' => __('Manga'),
                'emptyImage' => 'empty_manga_library.webp',
                'emptyHeading' => __('Manga Not Found'),
                'emptyDescription' => __('No manga found with the selected criteria.'),
                'dimStorageKey' => 'adapted-dim-library',
            ],
        };

        return view('catalog.adapted', $copy + [
            'kind' => $kind,
            'model' => $modelClass,
            'criteria' => $criteria,
            'query' => $request->safe()->except('page') + array_filter(['show' => $request->query('show')]),
            'searchTypes' => $searchTypes,
            'parameters' => [
                'kind' => $kind,
                'adaptation' => $adaptation->value,
            ],
            'adaptation' => $selectedAdaptation,
            'defaultAdaptation' => $defaultAdaptation,
        ]);
    }

    /**
     * Send the visitor to a random title of a kind adapted to anime.
     *
     * @param Request $request
     * @param int     $kind
     *
     * @return RedirectResponse
     */
    public function randomAdapted(Request $request, int $kind): RedirectResponse
    {
        $item = app(TitleBrowseService::class)->randomAdapted($kind, $this->adaptationFilter($request));

        if ($item === null) {
            return back();
        }

        return match ($kind) {
            UserLibraryKind::Anime => to_route('anime.details', $item),
            UserLibraryKind::Manga => to_route('manga.details', $item),
            UserLibraryKind::Novel => to_route('novels.details', $item),
            UserLibraryKind::Game => to_route('games.details', $item),
        };
    }

    /**
     * Show the trailers of a kind.
     *
     * @param GetSearchIndexRequest $request
     * @param int                   $kind
     *
     * @return Application|Factory|View
     */
    public function trailers(GetSearchIndexRequest $request, int $kind): Application|Factory|View
    {
        $modelClass = $this->modelClass($kind);
        $sort = $this->trailerSort($request);
        $searchTypes = $this->mediaTypes($kind);

        $criteria = SearchCriteria::fromRequest(
            $request,
            filters: $modelClass::webSearchFilters(),
            orders: $modelClass::webSearchOrders(),
            searchTypes: $searchTypes,
        );

        $parentIds = $criteria->isSearching()
            ? (new SearchIndex($modelClass, $criteria))
                ->libraryKind($kind)
                ->matchLibraryStatuses($request->user())
                ->keys()
            : null;

        $requestedVideoId = $request->integer('video');
        $featuredVideo = $requestedVideoId > 0
            ? $this->videoQuery($kind, $sort, $parentIds)->whereKey($requestedVideoId)->first()
            : null;
        $featuredVideoId = $featuredVideo?->id;
        $featuredVideo ??= $this->applyTrailerSort($this->videoQuery($kind, $sort, $parentIds), $sort)->first();

        $defaultSort = Str::kebab(TrailerSort::getKey(TrailerSort::JustAdded));
        $selectedSort = Str::kebab(TrailerSort::getKey($sort));

        $copy = match ($kind) {
            UserLibraryKind::Game => [
                'heading' => __('Game Trailers'),
                'description' => __('Watch game trailers, teasers and promotional videos on :x. Discover what is coming next and add it to your library.', ['x' => config('app.name')]),
                'canonicalUrl' => route('games.trailers'),
                'randomUrl' => route('games.trailers.random'),
                'randomLabel' => 'random game',
                'appArgument' => 'games/trailers',
                'parentUrl' => route('games.index'),
                'parentLabel' => __('Games'),
                'emptyImage' => 'empty_game_library.webp',
                'emptyHeading' => __('Trailers Not Found'),
                'emptyDescription' => __('No game trailers found with the selected criteria.'),
            ],
            UserLibraryKind::LiveAction => [
                'heading' => __('Live Action Trailers'),
                'description' => __('Watch live action trailers, teasers and promotional videos on :x. Discover what is coming next and add it to your library.', ['x' => config('app.name')]),
                'canonicalUrl' => route('live-action.trailers'),
                'randomUrl' => route('live-action.trailers.random'),
                'randomLabel' => 'random live action',
                'appArgument' => 'live-action/trailers',
                'parentUrl' => route('live-action.index'),
                'parentLabel' => __('Live Action'),
                'emptyImage' => 'empty_live_action_library.webp',
                'emptyHeading' => __('Trailers Not Found'),
                'emptyDescription' => __('No live action trailers found with the selected criteria.'),
            ],
            default => [
                'heading' => __('Anime Trailers'),
                'description' => __('Watch anime trailers, teasers and promotional videos on :x. Discover what is coming next and add it to your library.', ['x' => config('app.name')]),
                'canonicalUrl' => route('anime.trailers'),
                'randomUrl' => route('anime.trailers.random'),
                'randomLabel' => 'random anime',
                'appArgument' => 'anime/trailers',
                'parentUrl' => route('anime.index'),
                'parentLabel' => __('Anime'),
                'emptyImage' => 'empty_anime_library.webp',
                'emptyHeading' => __('Trailers Not Found'),
                'emptyDescription' => __('No anime trailers found with the selected criteria.'),
            ],
        };

        return view('catalog.trailers', $copy + [
            'kind' => $kind,
            'criteria' => $criteria,
            'query' => $request->safe()->except('page') + array_filter([
                'sort' => $selectedSort === $defaultSort ? null : $selectedSort,
                'video' => $featuredVideoId,
            ]),
            'searchTypes' => $searchTypes,
            'sortValue' => $sort,
            'featuredVideo' => $featuredVideo,
            'featuredVideoId' => $featuredVideoId,
            'sort' => $selectedSort,
            'defaultSort' => $defaultSort,
            'sortOptions' => [
                Str::kebab(TrailerSort::getKey(TrailerSort::JustAdded)) => __('Just Added'),
                Str::kebab(TrailerSort::getKey(TrailerSort::Trending)) => __('Trending'),
                Str::kebab(TrailerSort::getKey(TrailerSort::MostPopular)) => __('Most Popular'),
                Str::kebab(TrailerSort::getKey(TrailerSort::MostAnticipated)) => __('Most Anticipated'),
            ],
        ]);
    }

    /**
     * Send the visitor to a random title of a kind with a trailer.
     *
     * @param GetSearchIndexRequest $request
     * @param int                   $kind
     *
     * @return RedirectResponse
     */
    public function randomTrailer(GetSearchIndexRequest $request, int $kind): RedirectResponse
    {
        $modelClass = $this->modelClass($kind);
        $sort = $this->trailerSort($request);

        $criteria = SearchCriteria::fromRequest(
            $request,
            filters: $modelClass::webSearchFilters(),
            orders: $modelClass::webSearchOrders(),
            searchTypes: $this->mediaTypes($kind),
        );

        $parentIds = $criteria->isSearching()
            ? (new SearchIndex($modelClass, $criteria))
                ->libraryKind($kind)
                ->matchLibraryStatuses($request->user())
                ->keys()
            : null;

        $video = $this->videoQuery($kind, $sort, $parentIds)
            ->inRandomOrder()
            ->first();

        if ($video?->videoable === null) {
            return back();
        }

        return match ($kind) {
            UserLibraryKind::Game => to_route('games.details', $video->videoable),
            UserLibraryKind::LiveAction => to_route('live-action.details', $video->videoable),
            default => to_route('anime.details', $video->videoable),
        };
    }

    /**
     * The adaptation filter the request names.
     *
     * @param Request $request
     *
     * @return AdaptedAnimeFilter
     */
    protected function adaptationFilter(Request $request): AdaptedAnimeFilter
    {
        $key = ucfirst($request->string('show')->value());

        return AdaptedAnimeFilter::hasKey($key)
            ? AdaptedAnimeFilter::fromKey($key)
            : AdaptedAnimeFilter::Airing();
    }

    /**
     * The trailer sort the request names.
     *
     * @param Request $request
     *
     * @return int
     */
    protected function trailerSort(Request $request): int
    {
        $key = Str::studly($request->string('sort')->value());

        return TrailerSort::hasKey($key)
            ? TrailerSort::getValue($key)
            : TrailerSort::JustAdded;
    }
}
