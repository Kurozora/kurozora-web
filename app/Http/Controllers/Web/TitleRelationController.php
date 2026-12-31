<?php

namespace App\Http\Controllers\Web;

use App\Enums\UserLibraryKind;
use App\Http\Controllers\Controller;
use App\Models\Anime;
use App\Models\Game;
use App\Models\LiveAction;
use App\Models\Manga;
use App\Traits\Controller\ResolvesTitle;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class TitleRelationController extends Controller
{
    use ResolvesTitle;

    /**
     * Show the anime related to a title.
     *
     * @param Request         $request
     * @param Anime|null      $anime
     * @param Manga|null      $manga
     * @param Game|null       $game
     * @param LiveAction|null $liveAction
     *
     * @return Application|Factory|View
     */
    public function anime(Request $request, ?Anime $anime = null, ?Manga $manga = null, ?Game $game = null, ?LiveAction $liveAction = null): Application|Factory|View
    {
        $kind = $this->kind($request);
        $title = $this->title($request, $anime, $manga, $game, $liveAction)
            ->loadMissing(['media']);

        return view('title.related-anime', $this->titleViewData($kind, $title) + [
            'pageTitle' => match ($kind) {
                UserLibraryKind::Anime, UserLibraryKind::Game, UserLibraryKind::LiveAction => __('Relations'),
                UserLibraryKind::Manga, UserLibraryKind::Novel => __('Adaptations'),
            },
            'pageDescription' => __('An extensive list of sequel, prequel, side story, spin off, and adaptations of :x only on :y, the largest, free online anime, manga, game & music database in the world.', ['x' => $title->title, 'y' => config('app.name')]),
            'heading' => match ($kind) {
                UserLibraryKind::Anime, UserLibraryKind::Game, UserLibraryKind::LiveAction => __(':x’s Related Anime', ['x' => $title->title]),
                UserLibraryKind::Manga, UserLibraryKind::Novel => __(':x’s Adaptations', ['x' => $title->title]),
            },
            'canonicalUrl' => match ($kind) {
                UserLibraryKind::Anime => route('anime.related-anime', $title),
                UserLibraryKind::Manga => route('manga.related-anime', $title),
                UserLibraryKind::Novel => route('novels.related-anime', $title),
                UserLibraryKind::Game => route('games.related-anime', $title),
                UserLibraryKind::LiveAction => route('live-action.related-anime', $title),
            },
        ]);
    }

    /**
     * Show the manga related to a title.
     *
     * @param Request         $request
     * @param Anime|null      $anime
     * @param Manga|null      $manga
     * @param Game|null       $game
     * @param LiveAction|null $liveAction
     *
     * @return Application|Factory|View
     */
    public function manga(Request $request, ?Anime $anime = null, ?Manga $manga = null, ?Game $game = null, ?LiveAction $liveAction = null): Application|Factory|View
    {
        $kind = $this->kind($request);
        $title = $this->title($request, $anime, $manga, $game, $liveAction)
            ->loadMissing(['media']);

        return view('title.related-manga', $this->titleViewData($kind, $title) + [
            'pageTitle' => match ($kind) {
                UserLibraryKind::Anime, UserLibraryKind::Game => __('Adaptations'),
                UserLibraryKind::Manga, UserLibraryKind::Novel, UserLibraryKind::LiveAction => __('Relations'),
            },
            'pageDescription' => match ($kind) {
                UserLibraryKind::Anime => __('An extensive list of manga, manhua, manhwa, and light novel adaptations of :x only on :y, the largest, free online anime, manga, game & music database in the world.', ['x' => $title->title, 'y' => config('app.name')]),
                UserLibraryKind::Manga, UserLibraryKind::Novel => __('An extensive list of sequel, prequel, side story, spin off, and adaptations of :x only on :y, the largest, free online anime, manga, game & music database in the world.', ['x' => $title->title, 'y' => config('app.name')]),
                UserLibraryKind::Game => __('An extensive list of game, mod, and dlc to :x only on :y, the largest, free online anime, manga, game & music database in the world.', ['x' => $title->title, 'y' => config('app.name')]),
                UserLibraryKind::LiveAction => __('The manga and light novels :x is related to, on :y.', ['x' => $title->title, 'y' => config('app.name')]),
            },
            'heading' => match ($kind) {
                UserLibraryKind::Anime, UserLibraryKind::Game => __(':x’s Adaptations', ['x' => $title->title]),
                UserLibraryKind::Manga, UserLibraryKind::Novel, UserLibraryKind::LiveAction => __(':x’s Related Mangas', ['x' => $title->title]),
            },
            'routeSlug' => match ($kind) {
                UserLibraryKind::Anime, UserLibraryKind::Manga, UserLibraryKind::Novel, UserLibraryKind::LiveAction => 'related-mangas',
                UserLibraryKind::Game => 'related-literatures',
            },
            'canonicalUrl' => match ($kind) {
                UserLibraryKind::Anime => route('anime.related-mangas', $title),
                UserLibraryKind::Manga => route('manga.related-mangas', $title),
                UserLibraryKind::Novel => route('novels.related-mangas', $title),
                UserLibraryKind::Game => route('games.related-literatures', $title),
                UserLibraryKind::LiveAction => route('live-action.related-mangas', $title),
            },
        ]);
    }

    /**
     * Show the games related to a title.
     *
     * @param Request         $request
     * @param Anime|null      $anime
     * @param Manga|null      $manga
     * @param Game|null       $game
     * @param LiveAction|null $liveAction
     *
     * @return Application|Factory|View
     */
    public function games(Request $request, ?Anime $anime = null, ?Manga $manga = null, ?Game $game = null, ?LiveAction $liveAction = null): Application|Factory|View
    {
        $kind = $this->kind($request);
        $title = $this->title($request, $anime, $manga, $game, $liveAction)
            ->loadMissing(['media']);

        return view('title.related-games', $this->titleViewData($kind, $title) + [
            'pageTitle' => match ($kind) {
                UserLibraryKind::Anime, UserLibraryKind::Manga, UserLibraryKind::Novel, UserLibraryKind::LiveAction => __('Games'),
                UserLibraryKind::Game => __('Relations'),
            },
            'pageDescription' => match ($kind) {
                UserLibraryKind::Anime, UserLibraryKind::Manga, UserLibraryKind::Novel, UserLibraryKind::LiveAction => __('An extensive list of games of :x only on :y, the largest, free online anime, manga, game & music database in the world.', ['x' => $title->title, 'y' => config('app.name')]),
                UserLibraryKind::Game => __('An extensive list of sequel, prequel, mods, and dlc to :x only on :y, the largest, free online anime, manga, game & music database in the world.', ['x' => $title->title, 'y' => config('app.name')]),
            },
            'heading' => match ($kind) {
                UserLibraryKind::Anime, UserLibraryKind::Manga, UserLibraryKind::Novel, UserLibraryKind::LiveAction => __(':x’s Games', ['x' => $title->title]),
                UserLibraryKind::Game => __(':x’s Related Games', ['x' => $title->title]),
            },
            'canonicalUrl' => match ($kind) {
                UserLibraryKind::Anime => route('anime.related-games', $title),
                UserLibraryKind::Manga => route('manga.related-games', $title),
                UserLibraryKind::Novel => route('novels.related-games', $title),
                UserLibraryKind::Game => route('games.related-games', $title),
                UserLibraryKind::LiveAction => route('live-action.related-games', $title),
            },
        ]);
    }

    /**
     * Show the live action titles related to a title.
     *
     * @param Request         $request
     * @param Anime|null      $anime
     * @param Manga|null      $manga
     * @param Game|null       $game
     * @param LiveAction|null $liveAction
     *
     * @return Application|Factory|View
     */
    public function liveAction(Request $request, ?Anime $anime = null, ?Manga $manga = null, ?Game $game = null, ?LiveAction $liveAction = null): Application|Factory|View
    {
        $kind = $this->kind($request);
        $title = $this->title($request, $anime, $manga, $game, $liveAction)
            ->loadMissing(['media']);

        return view('title.related-live-action', $this->titleViewData($kind, $title) + [
            'pageTitle' => match ($kind) {
                UserLibraryKind::Anime, UserLibraryKind::Manga, UserLibraryKind::Novel, UserLibraryKind::Game => __('Live Action'),
                UserLibraryKind::LiveAction => __('Relations'),
            },
            'pageDescription' => match ($kind) {
                UserLibraryKind::Anime, UserLibraryKind::Manga, UserLibraryKind::Novel, UserLibraryKind::Game => __('The live action shows and movies of :x, on :y.', ['x' => $title->title, 'y' => config('app.name')]),
                UserLibraryKind::LiveAction => __('The sequels, prequels and other shows and movies related to :x, on :y.', ['x' => $title->title, 'y' => config('app.name')]),
            },
            'heading' => match ($kind) {
                UserLibraryKind::Anime, UserLibraryKind::Manga, UserLibraryKind::Novel, UserLibraryKind::Game => __(':x’s Live Action', ['x' => $title->title]),
                UserLibraryKind::LiveAction => __(':x’s Related Live Action', ['x' => $title->title]),
            },
            'canonicalUrl' => match ($kind) {
                UserLibraryKind::Anime => route('anime.related-live-action', $title),
                UserLibraryKind::Manga => route('manga.related-live-action', $title),
                UserLibraryKind::Novel => route('novels.related-live-action', $title),
                UserLibraryKind::Game => route('games.related-live-action', $title),
                UserLibraryKind::LiveAction => route('live-action.related-live-action', $title),
            },
        ]);
    }
}
