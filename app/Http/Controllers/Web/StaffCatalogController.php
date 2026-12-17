<?php

namespace App\Http\Controllers\Web;

use App\Enums\MediaCollection;
use App\Http\Controllers\Controller;
use App\Livewire\Staff\LookupList;
use App\Livewire\Staff\ModerationList;
use App\Models\Anime;
use App\Models\Episode;
use App\Models\Season;
use App\Support\EntryPresentation;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Number;

class StaffCatalogController extends Controller
{
    /**
     * The most anime the episode count report lists on a page.
     *
     * @var int
     */
    const int EPISODE_COUNTS_PER_PAGE = 100;

    /**
     * Show the lookups of a kind.
     *
     * @param string $kind
     *
     * @return Application|Factory|View
     */
    public function lookups(string $kind): Application|Factory|View
    {
        return view('staff.lookups', [
            'kind' => $kind,
            'title' => LookupList::titleOf($kind),
        ]);
    }

    /**
     * Show the newest content of a kind for moderation.
     *
     * @param string $kind
     *
     * @return Application|Factory|View
     */
    public function moderation(string $kind): Application|Factory|View
    {
        return view('staff.moderation', [
            'kind' => $kind,
            'title' => ModerationList::titleOf($kind),
        ]);
    }

    /**
     * Show the anime whose episode count differs from the episodes on Kurozora.
     *
     * @return Application|Factory|View
     */
    public function episodeCounts(): Application|Factory|View
    {
        $anime = Anime::withoutGlobalScopes()
            ->with(['translation', ...EntryPresentation::withImages(MediaCollection::Poster)])
            ->select([Anime::TABLE_NAME . '.id', Anime::TABLE_NAME . '.slug', Anime::TABLE_NAME . '.original_title', Anime::TABLE_NAME . '.episode_count', Anime::TABLE_NAME . '.status_id'])
            ->selectRaw('COUNT(' . Episode::TABLE_NAME . '.id) AS live_episode_count')
            ->join(Season::TABLE_NAME, function ($join) {
                $join->on(Season::TABLE_NAME . '.anime_id', '=', Anime::TABLE_NAME . '.id')
                    ->whereNull(Season::TABLE_NAME . '.deleted_at');
            })
            ->join(Episode::TABLE_NAME, function ($join) {
                $join->on(Episode::TABLE_NAME . '.season_id', '=', Season::TABLE_NAME . '.id')
                    ->whereNull(Episode::TABLE_NAME . '.deleted_at');
            })
            ->whereNull(Anime::TABLE_NAME . '.deleted_at')
            ->where(Anime::TABLE_NAME . '.episode_count', '>', 0)
            ->groupBy(Anime::TABLE_NAME . '.id')
            ->havingRaw('COUNT(' . Episode::TABLE_NAME . '.id) <> ' . Anime::TABLE_NAME . '.episode_count')
            ->orderBy(Anime::TABLE_NAME . '.original_title')
            ->simplePaginate(self::EPISODE_COUNTS_PER_PAGE);

        return view('staff.episode-counts', [
            'anime' => $anime,
            'rows' => collect($anime->items())->map(fn (Anime $title) => [
                'key' => $title->id,
                'url' => route('anime.edit', $title),
                'label' => (string) $title->title,
                'detail' => __(':x · counts :y, has :z', ['x' => $title->status?->name ?? __('Unknown'), 'y' => $title->episode_count, 'z' => $title->live_episode_count]),
                'isDetailRepeated' => true,
                'image' => EntryPresentation::firstImage($title, MediaCollection::Poster, 'anime_poster'),
                'imageShape' => 'poster',
                'isNSFW' => EntryPresentation::isAboveViewerTvRating($title),
                'cells' => [
                    'status' => $title->status?->name ?? __('Unknown'),
                    'count' => Number::format((int) $title->episode_count),
                    'live' => Number::format((int) $title->live_episode_count),
                    'difference' => Number::format((int) $title->live_episode_count - (int) $title->episode_count),
                ],
            ])->all(),
        ]);
    }
}
