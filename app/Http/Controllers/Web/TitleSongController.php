<?php

namespace App\Http\Controllers\Web;

use App\Enums\SongType;
use App\Enums\UserLibraryKind;
use App\Http\Controllers\Controller;
use App\Models\Anime;
use App\Models\Game;
use App\Models\LiveAction;
use App\Models\Manga;
use App\Models\MediaSong;
use App\Traits\Controller\ResolvesTitle;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class TitleSongController extends Controller
{
    use ResolvesTitle;

    /**
     * Show the songs of a title grouped by type.
     *
     * @param Request         $request
     * @param Anime|null      $anime
     * @param Manga|null      $manga
     * @param Game|null       $game
     * @param LiveAction|null $liveAction
     *
     * @return Application|Factory|View
     */
    public function index(Request $request, ?Anime $anime = null, ?Manga $manga = null, ?Game $game = null, ?LiveAction $liveAction = null): Application|Factory|View
    {
        $kind = $this->kind($request);
        $title = $this->title($request, $anime, $manga, $game, $liveAction)
            ->loadMissing(['media', 'translation']);
        $sort = SongType::asSelectArray();

        $mediaSongs = $title->mediaSongs()
            ->with([
                'song' => function ($query) {
                    $query->with(['media']);
                },
            ])
            ->get()
            ->sortBy(['position'])
            ->groupBy('type.description')
            ->sortKeysUsing(function ($key1, $key2) use ($sort) {
                $key1 = array_search($key1, $sort);
                $key2 = array_search($key2, $sort);

                return $key1 < $key2 ? -1 : 1;
            });

        return view('title.songs', $this->titleViewData($kind, $title) + [
            'mediaSongs' => $mediaSongs,
            'canonicalUrl' => match ($kind) {
                UserLibraryKind::Anime => route('anime.songs', $title),
                UserLibraryKind::Game => route('games.songs', $title),
                UserLibraryKind::LiveAction => route('live-action.songs', $title),
            },
            'detailsUrl' => match ($kind) {
                UserLibraryKind::Anime => route('anime.details', $title),
                UserLibraryKind::Game => route('games.details', $title),
                UserLibraryKind::LiveAction => route('live-action.details', $title),
            },
            'pageTitle' => match ($kind) {
                UserLibraryKind::Anime, UserLibraryKind::LiveAction => __(':x Opening & Ending Songs', ['x' => $title->title]),
                UserLibraryKind::Game => __(':x Songs', ['x' => $title->title]),
            },
            'metaDescription' => $this->metaDescription($kind, $title, $mediaSongs->flatten(1)),
        ]);
    }

    /**
     * The meta description of a title's songs page.
     *
     * @param int                   $kind
     * @param Anime|Game|LiveAction $title
     * @param Collection            $mediaSongs
     *
     * @return string
     */
    protected function metaDescription(int $kind, Anime|Game|LiveAction $title, Collection $mediaSongs): string
    {
        $songNames = $this->nameList($mediaSongs->map(function (MediaSong $mediaSong) {
            if ($mediaSong->song === null) {
                return null;
            }

            return filled($mediaSong->song->artist)
                ? __('“:x” by :y', ['x' => $mediaSong->song->original_title, 'y' => $mediaSong->song->artist])
                : __('“:x”', ['x' => $mediaSong->song->original_title]);
        }));

        if ($songNames === '') {
            return __('Discover all openings, endings and background music of :x only on :y, the largest, free online anime, manga, game & music database in the world.', ['x' => $title->title, 'y' => config('app.name')]);
        }

        return match ($kind) {
            UserLibraryKind::Anime, UserLibraryKind::LiveAction => __('The songs of :x include :y. Listen to every opening and ending on :app.', ['x' => $title->title, 'y' => $songNames, 'app' => config('app.name')]),
            UserLibraryKind::Game => __('The songs of :x include :y. Listen to every song on :app.', ['x' => $title->title, 'y' => $songNames, 'app' => config('app.name')]),
        };
    }
}
