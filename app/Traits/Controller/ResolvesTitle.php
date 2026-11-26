<?php

namespace App\Traits\Controller;

use App\Enums\UserLibraryKind;
use App\Models\Anime;
use App\Models\Game;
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
     * @param Request    $request
     * @param Anime|null $anime
     * @param Manga|null $manga
     * @param Game|null  $game
     *
     * @return Anime|Manga|Game
     */
    protected function title(Request $request, ?Anime $anime, ?Manga $manga, ?Game $game): Anime|Manga|Game
    {
        return match ($this->kind($request)) {
            UserLibraryKind::Anime => $anime,
            UserLibraryKind::Manga => $manga,
            UserLibraryKind::Game => $game,
        };
    }

    /**
     * The view data shared by every sub-page of a title.
     *
     * @param int              $kind
     * @param Anime|Manga|Game $title
     *
     * @return array
     */
    protected function titleViewData(int $kind, Anime|Manga|Game $title): array
    {
        return [
            'kind' => $kind,
            'parent' => $title,
            'ogType' => match ($kind) {
                UserLibraryKind::Anime, UserLibraryKind::Game => 'video.tv_show',
                UserLibraryKind::Manga => 'book',
            },
            'ogImagePoster' => match ($kind) {
                UserLibraryKind::Anime, UserLibraryKind::Manga => 'anime_poster.webp',
                UserLibraryKind::Game => 'game_poster.webp',
            },
            'appArgumentSegment' => match ($kind) {
                UserLibraryKind::Anime => 'anime',
                UserLibraryKind::Manga => 'manga',
                UserLibraryKind::Game => 'games',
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

        if ($shownNames->count() > 1) {
            return __(':x and :y', ['x' => $shownNames->slice(0, -1)->join(', '), 'y' => $shownNames->last()]);
        }

        return (string) $shownNames->first();
    }
}
