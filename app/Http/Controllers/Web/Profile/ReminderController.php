<?php

namespace App\Http\Controllers\Web\Profile;

use App\Enums\UserLibraryKind;
use App\Http\Controllers\Controller;
use App\Http\Requests\GetSearchIndexRequest;
use App\Models\User;
use App\Support\SearchCriteria;
use App\Traits\Controller\ConstrainsToLibrary;
use App\Traits\Controller\ResolvesKind;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class ReminderController extends Controller
{
    use ConstrainsToLibrary;
    use ResolvesKind;

    /**
     * Show a user's reminded titles of a kind.
     *
     * @param GetSearchIndexRequest $request
     * @param User                  $user
     * @param int                   $kind
     *
     * @return Application|Factory|View
     */
    public function index(GetSearchIndexRequest $request, User $user, int $kind): Application|Factory|View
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
                'title' => __('Anime Reminders'),
                'randomUrl' => route('profile.anime.reminders.random', $user),
                'randomLabel' => 'random anime',
                'emptyImage' => 'empty_anime_library.webp',
                'emptyHeading' => __('No Reminded Anime'),
                'emptyDescription' => __('Add an anime to reminders and it will show up here.'),
                'canonicalUrl' => route('profile.anime.reminders', $user),
            ],
            UserLibraryKind::Manga => [
                'title' => __('Manga Reminders'),
                'randomUrl' => route('profile.manga.reminders.random', $user),
                'randomLabel' => 'random manga',
                'emptyImage' => 'empty_manga_library.webp',
                'emptyHeading' => __('No Reminded Mangas'),
                'emptyDescription' => __('Add a manga to reminders and it will show up here.'),
                'canonicalUrl' => route('profile.manga.reminders', $user),
            ],
            UserLibraryKind::Game => [
                'title' => __('Game Reminders'),
                'randomUrl' => route('profile.games.reminders.random', $user),
                'randomLabel' => 'random game',
                'emptyImage' => 'empty_game_library.webp',
                'emptyHeading' => __('No Reminded Games'),
                'emptyDescription' => __('Add a game to reminders and it will show up here.'),
                'canonicalUrl' => route('profile.games.reminders', $user),
            ],
        };

        return view('profile.library.reminders', $copy + [
            'kind' => $kind,
            'user' => $user,
            'model' => $modelClass,
            'criteria' => $criteria,
            'query' => $request->safe()->except('page'),
            'searchTypes' => $searchTypes,
        ]);
    }

    /**
     * Send the visitor to a random reminded title of a user.
     *
     * @param User $user
     * @param int  $kind
     *
     * @return RedirectResponse
     */
    public function random(User $user, int $kind): RedirectResponse
    {
        $modelClass = $this->modelClass($kind);

        $item = $user->whereReminded($modelClass)
            ->tap($this->libraryConstraint($modelClass, $user))
            ->inRandomOrder()
            ->first();

        if ($item === null) {
            return back();
        }

        return match ($kind) {
            UserLibraryKind::Anime => to_route('anime.details', $item),
            UserLibraryKind::Manga => to_route('manga.details', $item),
            UserLibraryKind::Game => to_route('games.details', $item),
        };
    }
}
