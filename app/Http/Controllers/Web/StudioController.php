<?php

namespace App\Http\Controllers\Web;

use App\Enums\MediaCollection;
use App\Enums\StudioType;
use App\Events\ModelViewed;
use App\Http\Controllers\Controller;
use App\Http\Requests\GetSearchIndexRequest;
use App\Models\Studio;
use App\Support\SearchCriteria;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class StudioController extends Controller
{
    /**
     * Show the studios index.
     *
     * @param GetSearchIndexRequest $request
     *
     * @return Application|Factory|View
     */
    public function index(GetSearchIndexRequest $request): Application|Factory|View
    {
        $searchTypes = ['all' => __('All')] + StudioType::asSelectArray();

        $criteria = SearchCriteria::fromRequest(
            $request,
            filters: Studio::webSearchFilters(),
            orders: Studio::webSearchOrders(),
            searchTypes: $searchTypes,
        );

        return view('studio.index', [
            'criteria' => $criteria,
            'query' => $request->safe()->except('page'),
            'searchTypes' => $searchTypes,
        ]);
    }

    /**
     * Send the visitor to a random studio.
     *
     * @return RedirectResponse
     */
    public function random(): RedirectResponse
    {
        return to_route('studios.details', Studio::randomFirst());
    }

    /**
     * Show a studio's page.
     *
     * @param Request $request
     * @param Studio  $studio
     *
     * @return Application|Factory|View
     */
    public function show(Request $request, Studio $studio): Application|Factory|View
    {
        ModelViewed::dispatch($studio, $request->ip());

        $user = $request->user();

        $studio->load(['media'])
            ->when($user, function ($query, $user) use ($studio) {
                return $studio->loadMissing(['mediaRatings' => function ($query) use ($user) {
                    $query->where('user_id', '=', $user->id);
                }]);
            });

        if ($user === null) {
            $studio->setRelation('mediaRatings', collect());
        }

        return view('studio.details', [
            'studio' => $studio,
            'userRating' => $studio->mediaRatings,
            'reviewBoxID' => str()->random(20),
            'bannerUrl' => $studio->getFirstMediaFullUrl(MediaCollection::Banner()),
        ]);
    }

    /**
     * Show the anime of a studio.
     *
     * @param Studio $studio
     *
     * @return Application|Factory|View
     */
    public function anime(Studio $studio): Application|Factory|View
    {
        return view('studio.anime', [
            'studio' => $studio->load(['media']),
        ]);
    }

    /**
     * Show the manga of a studio.
     *
     * @param Studio $studio
     *
     * @return Application|Factory|View
     */
    public function manga(Studio $studio): Application|Factory|View
    {
        return view('studio.manga', [
            'studio' => $studio->load(['media']),
        ]);
    }

    /**
     * Show the games of a studio.
     *
     * @param Studio $studio
     *
     * @return Application|Factory|View
     */
    public function games(Studio $studio): Application|Factory|View
    {
        return view('studio.games', [
            'studio' => $studio->load(['media']),
        ]);
    }

    /**
     * Show the live action titles of a studio.
     *
     * @param Studio $studio
     *
     * @return Application|Factory|View
     */
    public function liveAction(Studio $studio): Application|Factory|View
    {
        return view('studio.live-action', [
            'studio' => $studio->load(['media']),
        ]);
    }
}
