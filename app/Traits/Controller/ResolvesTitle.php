<?php

namespace App\Traits\Controller;

use App\Enums\UserLibraryKind;
use App\Models\Anime;
use App\Models\Game;
use App\Models\LiveAction;
use App\Models\Manga;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

trait ResolvesTitle
{
    /**
     * The number of names listed in a meta description.
     *
     * @var int
     */
    protected const int META_NAME_LIMIT = 3;

    /**
     * The library kind of the current route.
     *
     * @param Request $request
     *
     * @return int
     */
    protected function kind(Request $request): int
    {
        return (int) $request->route('kind');
    }

    /**
     * The title bound to the current route.
     *
     * @param Request         $request
     * @param Anime|null      $anime
     * @param Manga|null      $manga
     * @param Game|null       $game
     * @param LiveAction|null $liveAction
     *
     * @return Anime|Manga|Game|LiveAction
     */
    protected function title(Request $request, ?Anime $anime, ?Manga $manga, ?Game $game, ?LiveAction $liveAction): Anime|Manga|Game|LiveAction
    {
        return match ($this->kind($request)) {
            UserLibraryKind::Anime => $anime,
            UserLibraryKind::Manga, UserLibraryKind::Novel => $manga,
            UserLibraryKind::Game => $game,
            UserLibraryKind::LiveAction => $liveAction,
        };
    }

    /**
     * The view data shared by every sub-page of a title.
     *
     * @param int                         $kind
     * @param Anime|Manga|Game|LiveAction $title
     *
     * @return array
     */
    protected function titleViewData(int $kind, Anime|Manga|Game|LiveAction $title): array
    {
        return [
            'kind' => $kind,
            'parent' => $title,
            'ogType' => match ($kind) {
                UserLibraryKind::Anime, UserLibraryKind::Game, UserLibraryKind::LiveAction => 'video.tv_show',
                UserLibraryKind::Manga, UserLibraryKind::Novel => 'book',
            },
            'appArgumentSegment' => match ($kind) {
                UserLibraryKind::Anime => 'anime',
                UserLibraryKind::Manga, UserLibraryKind::Novel => 'manga',
                UserLibraryKind::Game => 'games',
                UserLibraryKind::LiveAction => 'live-action',
            },
        ];
    }

    /**
     * Returns the first few names as a sentence list.
     *
     * @param Collection $names
     *
     * @return string
     */
    protected function nameList(Collection $names): string
    {
        $names = $names->filter()
            ->unique()
            ->values();
        $shownNames = $names->take(self::META_NAME_LIMIT);

        if ($names->count() > $shownNames->count()) {
            return __(':x and more', ['x' => $shownNames->join(', ')]);
        }

        return localized_list($shownNames);
    }
}
