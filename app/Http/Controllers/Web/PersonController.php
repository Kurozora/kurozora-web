<?php

namespace App\Http\Controllers\Web;

use App\Events\ModelViewed;
use App\Http\Controllers\Controller;
use App\Http\Requests\GetSearchIndexRequest;
use App\Models\Person;
use App\Support\SearchCriteria;
use Carbon\Month;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PersonController extends Controller
{
    /**
     * Show the people index.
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
            filters: Person::webSearchFilters(),
            orders: Person::webSearchOrders(),
            searchTypes: $searchTypes,
        );

        return view('person.index', [
            'criteria' => $criteria,
            'query' => $request->safe()->except('page'),
            'searchTypes' => $searchTypes,
        ]);
    }

    /**
     * Send the visitor to a random person.
     *
     * @return RedirectResponse
     */
    public function random(): RedirectResponse
    {
        return to_route('people.details', Person::randomFirst());
    }

    /**
     * Show a person's page.
     *
     * @param Request $request
     * @param Person  $person
     *
     * @return Application|Factory|View
     */
    public function show(Request $request, Person $person): Application|Factory|View
    {
        ModelViewed::dispatch($person, $request->ip());

        $user = $request->user();

        $person->load(['media', 'relationships.relatedPerson.media'])
            ->when($user, function ($query, $user) use ($person) {
                return $person->loadMissing(['mediaRatings' => function ($query) use ($user) {
                    $query->where('user_id', '=', $user->id);
                }]);
            });

        if ($user === null) {
            $person->setRelation('mediaRatings', collect());
        }

        return view('person.details', [
            'person' => $person,
            'userRating' => $person->mediaRatings,
            'reviewBoxID' => str()->random(20),
            'metaDescription' => $person->about ?: __('Explore the work of :x, rate them and read what other fans think on :app.', ['x' => $person->natural_name, 'app' => config('app.name')]),
        ]);
    }

    /**
     * Show the anime a person worked on.
     *
     * @param Person $person
     *
     * @return Application|Factory|View
     */
    public function anime(Person $person): Application|Factory|View
    {
        return view('person.anime', [
            'person' => $person->load(['media']),
        ]);
    }

    /**
     * Show the manga a person worked on.
     *
     * @param Person $person
     *
     * @return Application|Factory|View
     */
    public function manga(Person $person): Application|Factory|View
    {
        return view('person.manga', [
            'person' => $person->load(['media']),
        ]);
    }

    /**
     * Show the episodes a person worked on.
     *
     * @param Person $person
     *
     * @return Application|Factory|View
     */
    public function episodes(Person $person): Application|Factory|View
    {
        return view('person.episodes', [
            'person' => $person->load(['media']),
        ]);
    }

    /**
     * Show the games a person worked on.
     *
     * @param Person $person
     *
     * @return Application|Factory|View
     */
    public function games(Person $person): Application|Factory|View
    {
        return view('person.games', [
            'person' => $person->load(['media']),
        ]);
    }

    /**
     * Show the live action titles a person worked on.
     *
     * @param Person $person
     *
     * @return Application|Factory|View
     */
    public function liveAction(Person $person): Application|Factory|View
    {
        return view('person.live-action', [
            'person' => $person->load(['media']),
        ]);
    }

    /**
     * Show the characters a person voiced.
     *
     * @param Person $person
     *
     * @return Application|Factory|View
     */
    public function characters(Person $person): Application|Factory|View
    {
        return view('person.characters', [
            'person' => $person->load(['media']),
        ]);
    }

    /**
     * Show the songs a person sings.
     *
     * @param Person $person
     *
     * @return Application|Factory|View
     */
    public function songs(Person $person): Application|Factory|View
    {
        return view('person.songs', [
            'person' => $person->load(['media']),
        ]);
    }
}
