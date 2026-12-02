<?php

namespace App\Http\Controllers\Web;

use App\Events\ModelViewed;
use App\Http\Controllers\Controller;
use App\Http\Requests\GetSearchIndexRequest;
use App\Models\Anime;
use App\Models\Character;
use App\Models\Episode;
use App\Models\Game;
use App\Models\Manga;
use App\Support\SearchCriteria;
use App\Support\SearchIndex;
use App\Traits\Controller\PaginatesTitles;
use Carbon\Month;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CharacterController extends Controller
{
    use PaginatesTitles;

    /**
     * Show the characters index.
     *
     * @param GetSearchIndexRequest $request
     *
     * @return Application|Factory|View
     */
    public function index(GetSearchIndexRequest $request): Application|Factory|View
    {
        $criteria = SearchCriteria::fromRequest(
            $request,
            filters: Character::webSearchFilters(),
            orders: Character::webSearchOrders(),
            searchTypes: ['all' => __('All')] + collect(Month::cases())->mapWithKeys(fn (Month $month) => [$month->value => $month->name])->all(),
        );

        $characters = (new SearchIndex(Character::class, $criteria))
            ->hydrate(fn (Builder $query) => $query->with(['media', 'translation']))
            ->letter('name', 'translations')
            ->type('birth_month')
            ->paginate()
            ->withQueryString();

        return view('character.index', [
            'criteria' => $criteria,
            'characters' => $characters,
        ]);
    }

    /**
     * Send the visitor to a random character.
     *
     * @return RedirectResponse
     */
    public function random(): RedirectResponse
    {
        return to_route('characters.details', Character::randomFirst());
    }

    /**
     * Show a character's page.
     *
     * @param Request   $request
     * @param Character $character
     *
     * @return Application|Factory|View
     */
    public function show(Request $request, Character $character): Application|Factory|View
    {
        ModelViewed::dispatch($character, $request->ip());

        $user = $request->user();

        $character->load(['media'])
            ->when($user, function ($query, $user) use ($character) {
                return $character->loadMissing(['mediaRatings' => function ($query) use ($user) {
                    $query->where('user_id', '=', $user->id);
                }]);
            });

        if ($user === null) {
            $character->setRelation('mediaRatings', collect());
        }

        $series = $character->mostViewedSeries();

        return view('character.details', [
            'character' => $character,
            'userRating' => $character->mediaRatings,
            'reviewBoxID' => str()->random(20),
            'pageTitle' => $series === null
                ? $character->name
                : __(':x from :y', ['x' => $character->name, 'y' => $series->title]),
            'metaDescription' => $this->metaDescription($character, $series),
        ]);
    }

    /**
     * The meta description of a character's page.
     *
     * @param Character             $character
     * @param Anime|Manga|Game|null $series
     *
     * @return string
     */
    protected function metaDescription(Character $character, Anime|Manga|Game|null $series): string
    {
        if (filled($character->about)) {
            return $character->about;
        }

        return $series === null
            ? __('Meet :x, rate them and read what other fans think on :app.', ['x' => $character->name, 'app' => config('app.name')])
            : __('Meet :x from :y, rate them and read what other fans think on :app.', ['x' => $character->name, 'y' => $series->title, 'app' => config('app.name')]);
    }

    /**
     * Show the anime a character appears in.
     *
     * @param Character $character
     *
     * @return Application|Factory|View
     */
    public function anime(Character $character): Application|Factory|View
    {
        return view('character.anime', [
            'character' => $character->load(['media']),
            'titles' => $this->paginateTitles($character->anime()),
        ]);
    }

    /**
     * Show the episodes a character appears in.
     *
     * @param Character $character
     *
     * @return Application|Factory|View
     */
    public function episodes(Character $character): Application|Factory|View
    {
        return view('character.episodes', [
            'character' => $character->load(['media']),
            'episodes' => $character->episodes()
                ->with([
                    'anime' => function ($query) {
                        $query->with(['media', 'translation']);
                    },
                    'media',
                    'season' => function ($query) {
                        $query->with(['translation']);
                    },
                    'translation',
                ])
                ->when(auth()->user(), function ($query, $user) {
                    $query->withCount([
                        'userWatchedEpisodes as viewingsCount' => function ($query) use ($user) {
                            $query->where('user_id', $user->id)
                                ->completed();
                        },
                    ]);
                })
                ->orderBy(Episode::TABLE_NAME . '.started_at')
                ->paginate(25),
        ]);
    }

    /**
     * Show the manga a character appears in.
     *
     * @param Character $character
     *
     * @return Application|Factory|View
     */
    public function manga(Character $character): Application|Factory|View
    {
        return view('character.manga', [
            'character' => $character->load(['media']),
            'titles' => $this->paginateTitles($character->manga()),
        ]);
    }

    /**
     * Show the games a character appears in.
     *
     * @param Character $character
     *
     * @return Application|Factory|View
     */
    public function games(Character $character): Application|Factory|View
    {
        return view('character.games', [
            'character' => $character->load(['media']),
            'titles' => $this->paginateTitles($character->games()),
        ]);
    }

    /**
     * Show the people who voiced a character.
     *
     * @param Character $character
     *
     * @return Application|Factory|View
     */
    public function people(Character $character): Application|Factory|View
    {
        return view('character.people', [
            'character' => $character->load(['media']),
            'people' => $character->people()
                ->with(['media'])
                ->paginate(25),
        ]);
    }
}
