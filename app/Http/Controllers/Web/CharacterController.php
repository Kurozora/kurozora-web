<?php

namespace App\Http\Controllers\Web;

use App\Events\ModelViewed;
use App\Http\Controllers\Controller;
use App\Http\Requests\GetSearchIndexRequest;
use App\Models\Anime;
use App\Models\Character;
use App\Models\Game;
use App\Models\LiveAction;
use App\Models\Manga;
use App\Support\SearchCriteria;
use Carbon\Month;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CharacterController extends Controller
{
    /**
     * Show the characters index.
     *
     * @param GetSearchIndexRequest $request
     *
     * @return Application|Factory|View
     */
    public function index(GetSearchIndexRequest $request): Application|Factory|View
    {
        $searchTypes = ['all' => __('All')] + collect(Month::cases())->mapWithKeys(fn (Month $month) => [$month->value => $month->name])->all();

        $criteria = SearchCriteria::fromRequest(
            $request,
            filters: Character::webSearchFilters(),
            orders: Character::webSearchOrders(),
            searchTypes: $searchTypes,
        );

        return view('character.index', [
            'criteria' => $criteria,
            'query' => $request->safe()->except('page'),
            'searchTypes' => $searchTypes,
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
     * @param Character                        $character
     * @param Anime|Manga|Game|LiveAction|null $series
     *
     * @return string
     */
    protected function metaDescription(Character $character, Anime|Manga|Game|LiveAction|null $series): string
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
        ]);
    }

    /**
     * Show the live action titles a character appears in.
     *
     * @param Character $character
     *
     * @return Application|Factory|View
     */
    public function liveAction(Character $character): Application|Factory|View
    {
        return view('character.live-action', [
            'character' => $character->load(['media']),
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
        ]);
    }

    /**
     * Show the songs a character sings.
     *
     * @param Character $character
     *
     * @return Application|Factory|View
     */
    public function songs(Character $character): Application|Factory|View
    {
        return view('character.songs', [
            'character' => $character->load(['media']),
        ]);
    }
}
