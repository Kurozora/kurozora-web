<?php

namespace App\Http\Controllers\Web;

use App\Enums\UserLibraryKind;
use App\Http\Controllers\Controller;
use App\Models\Anime;
use App\Models\Game;
use App\Models\Manga;
use App\Models\Studio;
use App\Traits\Controller\ResolvesTitle;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class TitleStudioController extends Controller
{
    use ResolvesTitle;

    /**
     * Show the studios of a title.
     *
     * @param Request    $request
     * @param Anime|null $anime
     * @param Manga|null $manga
     * @param Game|null  $game
     *
     * @return Application|Factory|View
     */
    public function index(Request $request, ?Anime $anime = null, ?Manga $manga = null, ?Game $game = null): Application|Factory|View
    {
        $kind = $this->kind($request);
        $title = $this->title($request, $anime, $manga, $game)
            ->loadMissing(['media', 'translation']);

        $studios = $title->studios()
            ->with('media')
            ->paginate(25);

        return view('title.studios', $this->titleViewData($kind, $title) + [
            'studios' => $studios,
            'canonicalUrl' => match ($kind) {
                UserLibraryKind::Anime => route('anime.studios', $title),
                UserLibraryKind::Manga => route('manga.studios', $title),
                UserLibraryKind::Game => route('games.studios', $title),
            },
            'pageTitle' => __(':x Studios', ['x' => $title->title]),
            'metaDescription' => $this->metaDescription($title, $studios->getCollection()),
        ]);
    }

    /**
     * The meta description of a title's studios page.
     *
     * @param Anime|Manga|Game $title
     * @param Collection       $studios
     *
     * @return string
     */
    protected function metaDescription(Anime|Manga|Game $title, Collection $studios): string
    {
        $studioNames = $this->nameList($studios
            ->sortByDesc(fn (Studio $studio) => $studio->pivot->is_studio || $studio->pivot->is_publisher)
            ->pluck('name'));

        return $studioNames === ''
            ? __('An extensive list of :x studios only on :y, the largest, free online anime, manga, game & music database in the world.', ['x' => $title->title, 'y' => config('app.name')])
            : __('The studios behind :x include :y. See every studio on :app.', ['x' => $title->title, 'y' => $studioNames, 'app' => config('app.name')]);
    }
}
