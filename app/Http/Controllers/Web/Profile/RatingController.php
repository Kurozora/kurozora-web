<?php

namespace App\Http\Controllers\Web\Profile;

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
        $criteria = SearchCriteria::fromRequest(
            $request,
            filters: MediaRating::webSearchFilters(),
            orders: MediaRating::webSearchOrders(),
        );

        return view('profile.ratings', [
            'user' => $user,
            'criteria' => $criteria,
            'query' => $request->safe()->except('page'),
        ]);
    }
}
