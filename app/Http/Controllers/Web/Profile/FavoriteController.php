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

class FavoriteController extends Controller
{
    use ResolvesKind;

    /**
     * Show a user's favorite titles of a kind.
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
                'title' => __(':x’s Favorite Anime', ['x' => $user->username]),
                'randomUrl' => route('profile.anime.favorites.random', $user),
                'randomLabel' => 'random anime',
                'emptyImage' => 'empty_anime_library.webp',
                'emptyHeading' => __('No Favorite Anime'),
                'emptyDescription' => __('Favorite an anime and it will show up here.'),
                'canonicalUrl' => route('profile.anime.favorites', $user),
            ],
            UserLibraryKind::Manga => [
                'title' => __(':x’s Favorite Manga', ['x' => $user->username]),
                'randomUrl' => route('profile.manga.favorites.random', $user),
                'randomLabel' => 'random manga',
                'emptyImage' => 'empty_manga_library.webp',
                'emptyHeading' => __('No Favorite Mangas'),
                'emptyDescription' => __('Favorite a manga and it will show up here.'),
                'canonicalUrl' => route('profile.manga.favorites', $user),
            ],
            UserLibraryKind::Novel => [
                'title' => __(':x’s Favorite Novels', ['x' => $user->username]),
                'randomUrl' => route('profile.novels.favorites.random', $user),
                'randomLabel' => 'random novel',
                'emptyImage' => 'empty_novel_library.webp',
                'emptyHeading' => __('No Favorite Novels'),
                'emptyDescription' => __('Favorite a novel and it will show up here.'),
                'canonicalUrl' => route('profile.novels.favorites', $user),
            ],
            UserLibraryKind::Game => [
                'title' => __(':x’s Favorite Game', ['x' => $user->username]),
                'randomUrl' => route('profile.games.favorites.random', $user),
                'randomLabel' => 'random game',
                'emptyImage' => 'empty_game_library.webp',
                'emptyHeading' => __('No Favorite Games'),
                'emptyDescription' => __('Favorite a game and it will show up here.'),
                'canonicalUrl' => route('profile.games.favorites', $user),
            ],
            UserLibraryKind::LiveAction => [
                'title' => __(':x’s Favorite Live Action', ['x' => $user->username]),
                'randomUrl' => route('profile.live-action.favorites.random', $user),
                'randomLabel' => 'random live action',
                'emptyImage' => 'empty_live_action_library.webp',
                'emptyHeading' => __('No Favorite Live Action'),
                'emptyDescription' => __('Favorite a live action and it will show up here.'),
                'canonicalUrl' => route('profile.live-action.favorites', $user),
            ],
        };

        return view('profile.library.favorites', $copy + [
            'kind' => $kind,
            'user' => $user,
            'model' => $modelClass,
            'criteria' => $criteria,
            'query' => $request->safe()->except('page'),
            'searchTypes' => $searchTypes,
            'kindLinks' => [
                UserLibraryKind::Anime => ['title' => __('Anime'), 'url' => route('profile.anime.favorites', $user)],
                UserLibraryKind::Manga => ['title' => __('Manga'), 'url' => route('profile.manga.favorites', $user)],
                UserLibraryKind::Novel => ['title' => __('Novels'), 'url' => route('profile.novels.favorites', $user)],
                UserLibraryKind::Game => ['title' => __('Games'), 'url' => route('profile.games.favorites', $user)],
                UserLibraryKind::LiveAction => ['title' => __('Live Action'), 'url' => route('profile.live-action.favorites', $user)],
            ],
        ]);
    }

    /**
     * Send the visitor to a random favorite title of a user.
     *
     * @param User $user
     * @param int  $kind
     *
     * @return RedirectResponse
     */
    public function random(User $user, int $kind): RedirectResponse
    {
        $item = app(UserListRandomService::class)->favorite($user, $kind);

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
}
