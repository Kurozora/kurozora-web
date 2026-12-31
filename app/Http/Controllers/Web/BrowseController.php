<?php

namespace App\Http\Controllers\Web;

use App\Enums\SeasonOfYear;
use App\Enums\TitleType;
use App\Enums\UserLibraryKind;
use App\Http\Controllers\Controller;
use App\Http\Requests\GetSearchIndexRequest;
use App\Models\LiveAction;
use App\Models\Manga;
use App\Services\TitleBrowseService;
use App\Support\SearchCriteria;
use App\Traits\Controller\ResolvesKind;
use BenSampo\Enum\Exceptions\InvalidEnumKeyException;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class BrowseController extends Controller
{
    use ResolvesKind;

    /**
     * Show the upcoming titles of a kind.
     *
     * @param GetSearchIndexRequest $request
     * @param int                   $kind
     *
     * @return Application|Factory|View
     */
    public function upcoming(GetSearchIndexRequest $request, int $kind): Application|Factory|View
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
                'noun' => __('Anime'),
                'heading' => __('Upcoming Anime'),
                'description' => __('Browse the upcoming anime season. Join the :x community and create your anime, manga and game list. Discover songs, episodes and read reviews and news!', ['x' => config('app.name')]),
                'canonicalUrl' => route('anime.upcoming.index'),
                'randomUrl' => route('anime.upcoming.random'),
                'randomLabel' => 'random upcoming anime',
                'emptyImage' => 'empty_anime_library.webp',
                'emptyHeading' => __('No Upcoming Anime'),
                'emptyDescription' => __('There are currently no upcoming anime.'),
            ],
            UserLibraryKind::Manga => [
                'noun' => __('Manga'),
                'heading' => __('Upcoming Manga'),
                'description' => __('Browse the upcoming manga season. Join the :x community and create your anime, manga and game list. Discover songs, episodes and read reviews and news!', ['x' => config('app.name')]),
                'canonicalUrl' => route('manga.upcoming.index'),
                'randomUrl' => route('manga.upcoming.random'),
                'randomLabel' => 'random upcoming manga',
                'emptyImage' => 'empty_manga_library.webp',
                'emptyHeading' => __('No Upcoming Manga'),
                'emptyDescription' => __('There are currently no upcoming manga.'),
            ],
            UserLibraryKind::Novel => [
                'noun' => __('Novels'),
                'heading' => __('Upcoming Novels'),
                'description' => __('Browse the upcoming novel season. Join the :x community and create your anime, manga and game list. Discover songs, episodes and read reviews and news!', ['x' => config('app.name')]),
                'canonicalUrl' => route('novels.upcoming.index'),
                'randomUrl' => route('novels.upcoming.random'),
                'randomLabel' => 'random upcoming novel',
                'emptyImage' => 'empty_novel_library.webp',
                'emptyHeading' => __('No Upcoming Novels'),
                'emptyDescription' => __('There are currently no upcoming novels.'),
            ],
            UserLibraryKind::Game => [
                'noun' => __('Games'),
                'heading' => __('Upcoming Games'),
                'description' => __('Browse the upcoming game season. Join the :x community and create your anime, manga and game list. Discover songs, episodes and read reviews and news!', ['x' => config('app.name')]),
                'canonicalUrl' => route('games.upcoming.index'),
                'randomUrl' => route('games.upcoming.random'),
                'randomLabel' => 'random upcoming game',
                'emptyImage' => 'empty_game_library.webp',
                'emptyHeading' => __('No Upcoming Games'),
                'emptyDescription' => __('There are currently no upcoming games.'),
            ],
            UserLibraryKind::LiveAction => [
                'noun' => __('Live Action'),
                'heading' => __('Upcoming Live Action'),
                'description' => __('Browse the upcoming live action shows and movies based on anime and manga on :x.', ['x' => config('app.name')]),
                'canonicalUrl' => route('live-action.upcoming.index'),
                'randomUrl' => route('live-action.upcoming.random'),
                'randomLabel' => 'random upcoming live action',
                'emptyImage' => 'empty_live_action_library.webp',
                'emptyHeading' => __('No Upcoming Live Action'),
                'emptyDescription' => __('There are currently no upcoming live action titles.'),
            ],
        };

        return view('browse.upcoming', $copy + [
            'kind' => $kind,
            'model' => $modelClass,
            'criteria' => $criteria,
            'query' => $request->safe()->except('page'),
            'searchTypes' => $searchTypes,
            'parameters' => [
                'kind' => $kind,
                'dateColumn' => $this->dateColumn($kind),
            ],
        ]);
    }

    /**
     * Send the visitor to a random upcoming title of a kind.
     *
     * @param int $kind
     *
     * @return RedirectResponse
     */
    public function randomUpcoming(int $kind): RedirectResponse
    {
        $item = app(TitleBrowseService::class)->randomUpcoming($kind);

        if ($item === null) {
            return back();
        }

        return match ($kind) {
            UserLibraryKind::Anime => to_route('anime.details', $item),
            UserLibraryKind::Manga => to_route('manga.details', $item),
            UserLibraryKind::Novel => to_route('novels.details', $item),
            UserLibraryKind::Game => to_route('games.details', $item),
            UserLibraryKind::LiveAction => to_route('live-action.details', $item),
        };
    }

    /**
     * Show the titles of a kind continuing this season.
     *
     * @param GetSearchIndexRequest $request
     * @param int                   $kind
     *
     * @return Application|Factory|View
     */
    public function continuing(GetSearchIndexRequest $request, int $kind): Application|Factory|View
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
                'noun' => __('Anime'),
                'heading' => __('Continuing Anime'),
                'description' => __('Browse the anime continuing this season. Join the :x community and create your anime, manga and game list. Discover songs, episodes and read reviews and news!', ['x' => config('app.name')]),
                'canonicalUrl' => route('anime.continuing.index'),
                'randomUrl' => route('anime.continuing.random'),
                'randomLabel' => 'random continuing anime',
                'emptyImage' => 'empty_anime_library.webp',
                'emptyHeading' => __('No Continuing Anime'),
                'emptyDescription' => __('There are currently no ongoing anime.'),
            ],
            UserLibraryKind::Manga => [
                'noun' => __('Manga'),
                'heading' => __('Continuing Manga'),
                'description' => __('Browse the manga continuing this season. Join the :x community and create your anime, manga and game list. Discover songs, episodes and read reviews and news!', ['x' => config('app.name')]),
                'canonicalUrl' => route('manga.continuing.index'),
                'randomUrl' => route('manga.continuing.random'),
                'randomLabel' => 'random continuing manga',
                'emptyImage' => 'empty_manga_library.webp',
                'emptyHeading' => __('No Continuing Manga'),
                'emptyDescription' => __('There are currently no ongoing manga.'),
            ],
            UserLibraryKind::Novel => [
                'noun' => __('Novels'),
                'heading' => __('Continuing Novels'),
                'description' => __('Browse the novels continuing this season. Join the :x community and create your anime, manga and game list. Discover songs, episodes and read reviews and news!', ['x' => config('app.name')]),
                'canonicalUrl' => route('novels.continuing.index'),
                'randomUrl' => route('novels.continuing.random'),
                'randomLabel' => 'random continuing novel',
                'emptyImage' => 'empty_novel_library.webp',
                'emptyHeading' => __('No Continuing Novels'),
                'emptyDescription' => __('There are currently no ongoing novels.'),
            ],
        };

        return view('browse.continuing', $copy + [
            'kind' => $kind,
            'model' => $modelClass,
            'criteria' => $criteria,
            'query' => $request->safe()->except('page'),
            'searchTypes' => $searchTypes,
            'parameters' => [
                'kind' => $kind,
                'dateColumn' => $this->dateColumn($kind),
                'statusID' => app(TitleBrowseService::class)->continuingStatusID($kind),
                'seasonStartDate' => app(TitleBrowseService::class)->seasonStartDate()->toDateString(),
            ],
        ]);
    }

    /**
     * Send the visitor to a random title of a kind continuing this season.
     *
     * @param int $kind
     *
     * @return RedirectResponse
     */
    public function randomContinuing(int $kind): RedirectResponse
    {
        $item = app(TitleBrowseService::class)->randomContinuing($kind);

        if ($item === null) {
            return back();
        }

        return match ($kind) {
            UserLibraryKind::Anime => to_route('anime.details', $item),
            UserLibraryKind::Manga => to_route('manga.details', $item),
            UserLibraryKind::Novel => to_route('novels.details', $item),
        };
    }

    /**
     * Show the titles of a kind released in a season of a year.
     *
     * @param string $year
     * @param string $season
     * @param int    $kind
     *
     * @return Application|Factory|View|RedirectResponse
     */
    public function seasons(string $year, string $season, int $kind): Application|Factory|View|RedirectResponse
    {
        if (!is_numeric($year) || (int) $year < 1917) {
            return $this->redirectToSeasons($kind);
        }

        try {
            $seasonOfYear = SeasonOfYear::fromKey(str($season)->ucfirst());
        } catch (InvalidEnumKeyException) {
            return $this->redirectToSeasons($kind);
        }

        $year = (int) $year;
        $modelClass = $this->modelClass($kind);
        $seasonColumn = match ($kind) {
            UserLibraryKind::Anime, UserLibraryKind::LiveAction => 'air_season',
            UserLibraryKind::Manga, UserLibraryKind::Novel, UserLibraryKind::Game => 'publication_season',
        };
        $dateColumn = $this->dateColumn($kind);

        $mediaTypes = DB::table($modelClass::TABLE_NAME)
            ->select('media_type_id')
            ->where([
                [$seasonColumn, '=', $seasonOfYear->value],
                [$dateColumn, '>=', $year . '-01-01'],
                [$dateColumn, '<=', $year . '-12-31'],
            ])
            ->whereNotNull('media_type_id')
            ->when($modelClass === LiveAction::class, function (Builder $query) {
                $query->whereNull('deleted_at');
            })
            ->when($modelClass === Manga::class, function (Builder $query) use ($kind) {
                $query->whereNotIn('media_type_id', Manga::typesOutsideKind($kind));
            })
            ->groupBy('media_type_id')
            ->orderBy('media_type_id')
            ->pluck('media_type_id')
            ->map(fn (mixed $mediaTypeID) => TitleType::coerce((int) $mediaTypeID))
            ->filter();

        $copy = match ($kind) {
            UserLibraryKind::Anime => [
                'noun' => __('Anime'),
                'heading' => __('Seasonal Anime'),
                'description' => __('Browse the :x :y anime season. Join the :z community and create your anime, manga and game list. Discover songs, episodes and read reviews and news!', ['x' => $seasonOfYear->key, 'y' => $year, 'z' => config('app.name')]),
                'canonicalUrl' => route('anime.seasons.year.season', [$year, $seasonOfYear->key]),
                'emptyImage' => 'empty_anime_library.webp',
                'emptyHeading' => __('No Anime'),
                'emptyDescription' => __('There are no anime airing this season.'),
            ],
            UserLibraryKind::Manga => [
                'noun' => __('Manga'),
                'heading' => __('Seasonal Manga'),
                'description' => __('Browse the :x :y manga season. Join the :z community and create your anime, manga and game list. Discover songs, episodes and read reviews and news!', ['x' => $seasonOfYear->key, 'y' => $year, 'z' => config('app.name')]),
                'canonicalUrl' => route('manga.seasons.year.season', [$year, $seasonOfYear->key]),
                'emptyImage' => 'empty_manga_library.webp',
                'emptyHeading' => __('No Manga'),
                'emptyDescription' => __('There are no manga publishing this season.'),
            ],
            UserLibraryKind::Novel => [
                'noun' => __('Novels'),
                'heading' => __('Seasonal Novels'),
                'description' => __('Browse the :x :y novel season. Join the :z community and create your anime, manga and game list. Discover songs, episodes and read reviews and news!', ['x' => $seasonOfYear->key, 'y' => $year, 'z' => config('app.name')]),
                'canonicalUrl' => route('novels.seasons.year.season', [$year, $seasonOfYear->key]),
                'emptyImage' => 'empty_novel_library.webp',
                'emptyHeading' => __('No Novels'),
                'emptyDescription' => __('There are no novels publishing this season.'),
            ],
            UserLibraryKind::Game => [
                'noun' => __('Games'),
                'heading' => __('Seasonal Games'),
                'description' => __('Browse the :x :y game season. Join the :z community and create your anime, manga and game list. Discover songs, episodes and read reviews and news!', ['x' => $seasonOfYear->key, 'y' => $year, 'z' => config('app.name')]),
                'canonicalUrl' => route('games.seasons.year.season', [$year, $seasonOfYear->key]),
                'emptyImage' => 'empty_game_library.webp',
                'emptyHeading' => __('No Games'),
                'emptyDescription' => __('There are no games publishing this season.'),
            ],
            UserLibraryKind::LiveAction => [
                'noun' => __('Live Action'),
                'heading' => __('Seasonal Live Action'),
                'description' => __('Browse the live action shows and movies of :x :y on :z.', ['x' => $seasonOfYear->key, 'y' => $year, 'z' => config('app.name')]),
                'canonicalUrl' => route('live-action.seasons.year.season', [$year, $seasonOfYear->key]),
                'emptyImage' => 'empty_live_action_library.webp',
                'emptyHeading' => __('No Live Action'),
                'emptyDescription' => __('There are no live action titles airing this season.'),
            ],
        };

        return view('browse.seasons', $copy + [
            'kind' => $kind,
            'modelClass' => $modelClass,
            'year' => $year,
            'seasonOfYear' => $seasonOfYear,
            'mediaTypes' => $mediaTypes,
        ]);
    }

    /**
     * Show the archive of seasons of a kind.
     *
     * @param int $kind
     *
     * @return Application|Factory|View
     */
    public function archive(int $kind): Application|Factory|View
    {
        $copy = match ($kind) {
            UserLibraryKind::Anime => [
                'noun' => __('Anime'),
                'heading' => __('Seasonal Anime Archive'),
                'description' => __('Browse the archive of anime seasons. Join the :x community and create your anime, manga and game list. Discover songs, episodes and read reviews and news!', ['x' => config('app.name')]),
                'canonicalUrl' => route('anime.seasons.archive'),
            ],
            UserLibraryKind::Manga => [
                'noun' => __('Manga'),
                'heading' => __('Seasonal Manga Archive'),
                'description' => __('Browse the archive of manga seasons. Join the :x community and create your anime, manga and game list. Discover songs, episodes and read reviews and news!', ['x' => config('app.name')]),
                'canonicalUrl' => route('manga.seasons.archive'),
            ],
            UserLibraryKind::Novel => [
                'noun' => __('Novels'),
                'heading' => __('Seasonal Novels Archive'),
                'description' => __('Browse the archive of novel seasons. Join the :x community and create your anime, manga and game list. Discover songs, episodes and read reviews and news!', ['x' => config('app.name')]),
                'canonicalUrl' => route('novels.seasons.archive'),
            ],
            UserLibraryKind::Game => [
                'noun' => __('Games'),
                'heading' => __('Seasonal Games Archive'),
                'description' => __('Browse the archive of game seasons. Join the :x community and create your anime, manga and game list. Discover songs, episodes and read reviews and news!', ['x' => config('app.name')]),
                'canonicalUrl' => route('games.seasons.archive'),
            ],
            UserLibraryKind::LiveAction => [
                'noun' => __('Live Action'),
                'heading' => __('Seasonal Live Action Archive'),
                'description' => __('Browse every season of live action shows and movies on :x.', ['x' => config('app.name')]),
                'canonicalUrl' => route('live-action.seasons.archive'),
            ],
        };

        return view('browse.archive', $copy + [
            'kind' => $kind,
            'modelClass' => $this->modelClass($kind),
        ]);
    }

    /**
     * The release date column of a kind.
     *
     * @param int $kind
     *
     * @return string
     */
    protected function dateColumn(int $kind): string
    {
        return app(TitleBrowseService::class)->dateColumn($kind);
    }

    /**
     * Send the visitor to the current season of a kind.
     *
     * @param int $kind
     *
     * @return RedirectResponse
     */
    protected function redirectToSeasons(int $kind): RedirectResponse
    {
        return match ($kind) {
            UserLibraryKind::Anime => to_route('anime.seasons.index'),
            UserLibraryKind::Manga => to_route('manga.seasons.index'),
            UserLibraryKind::Novel => to_route('novels.seasons.index'),
            UserLibraryKind::Game => to_route('games.seasons.index'),
            UserLibraryKind::LiveAction => to_route('live-action.seasons.index'),
        };
    }
}
