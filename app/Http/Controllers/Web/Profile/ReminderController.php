<?php

namespace App\Http\Controllers\Web\Profile;

use App\Enums\UserLibraryKind;
use App\Http\Controllers\Controller;
use App\Http\Requests\GetSearchIndexRequest;
use App\Models\User;
use App\Services\UserListRandomService;
use App\Support\SearchCriteria;
use App\Traits\Controller\ResolvesKind;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class ReminderController extends Controller
{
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
            UserLibraryKind::LiveAction => [
                'title' => __('Live Action Reminders'),
                'randomUrl' => route('profile.live-action.reminders.random', $user),
                'randomLabel' => 'random live action',
                'emptyImage' => 'empty_live_action_library.webp',
                'emptyHeading' => __('No Reminded Live Action'),
                'emptyDescription' => __('Add a live action to reminders and it will show up here.'),
                'canonicalUrl' => route('profile.live-action.reminders', $user),
            ],
        };

        return view('profile.library.reminders', $copy + [
            'kind' => $kind,
            'user' => $user,
            'model' => $modelClass,
            'criteria' => $criteria,
            'query' => $request->safe()->except('page'),
            'searchTypes' => $searchTypes,
            'kindLinks' => [
                UserLibraryKind::Anime => ['title' => __('Anime'), 'url' => route('profile.anime.reminders', $user)],
                UserLibraryKind::LiveAction => ['title' => __('Live Action'), 'url' => route('profile.live-action.reminders', $user)],
            ],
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
        $item = app(UserListRandomService::class)->reminder($user, $kind);

        if ($item === null) {
            return back();
        }

        return match ($kind) {
            UserLibraryKind::Anime => to_route('anime.details', $item),
            UserLibraryKind::Manga => to_route('manga.details', $item),
            UserLibraryKind::Game => to_route('games.details', $item),
            UserLibraryKind::LiveAction => to_route('live-action.details', $item),
        };
    }
}
