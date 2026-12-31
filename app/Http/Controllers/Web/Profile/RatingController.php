<?php

namespace App\Http\Controllers\Web\Profile;

use App\Enums\ReviewKind;
use App\Http\Controllers\Controller;
use App\Http\Requests\GetSearchIndexRequest;
use App\Models\MediaRating;
use App\Models\User;
use App\Support\SearchCriteria;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;

class RatingController extends Controller
{
    /**
     * Show a user's ratings and reviews.
     *
     * @param GetSearchIndexRequest $request
     * @param User                  $user
     *
     * @return Application|Factory|View
     */
    public function index(GetSearchIndexRequest $request, User $user): Application|Factory|View
    {
        $searchTypes = $this->ratingKinds();

        $criteria = SearchCriteria::fromRequest(
            $request,
            filters: MediaRating::webSearchFilters(),
            orders: MediaRating::webSearchOrders(),
            searchTypes: $searchTypes,
        );

        return view('profile.ratings', [
            'user' => $user,
            'criteria' => $criteria,
            'query' => $request->safe()->except('page'),
            'searchTypes' => $searchTypes,
        ]);
    }

    /**
     * The kinds of rated models keyed by their review kind.
     *
     * @return array
     */
    protected function ratingKinds(): array
    {
        return [
            'all' => __('All'),
            ReviewKind::Anime => 'Anime',
            ReviewKind::Manga => 'Manga',
            ReviewKind::Game => 'Games',
            ReviewKind::LiveAction => 'Live Action',
            ReviewKind::Episode => 'Episodes',
            ReviewKind::Song => 'Songs',
            ReviewKind::Character => 'Characters',
            ReviewKind::Person => 'People',
            ReviewKind::Studio => 'Studios',
        ];
    }
}
