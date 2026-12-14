<?php

namespace App\Http\Controllers\Web;

use App\Enums\EpisodeFillerKind;
use App\Events\ModelViewed;
use App\Http\Controllers\Controller;
use App\Http\Requests\GetSearchIndexRequest;
use App\Models\Anime;
use App\Models\Character;
use App\Models\Episode;
use App\Models\Season;
use App\Support\SearchCriteria;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class SeasonController extends Controller
{
    /**
     * Show an anime's seasons.
     *
     * @param Anime $anime
     *
     * @return Application|Factory|View
     */
    public function index(Anime $anime): Application|Factory|View
    {
        $anime->load(['media', 'translation']);

        return view('season.details', [
            'anime' => $anime,
        ]);
    }

    /**
     * Show a season's episodes.
     *
     * @param GetSearchIndexRequest $request
     * @param Season                $season
     *
     * @return Application|Factory|View
     */
    public function episodes(GetSearchIndexRequest $request, Season $season): Application|Factory|View
    {
        ModelViewed::dispatch($season, $request->ip());

        $season->loadMissing([
            'anime' => function ($query) {
                $query->withoutGlobalScopes()
                    ->with(['media', 'translation']);
            },
            'media',
            'translation',
        ]);
        $anime = $season->anime;
        $characters = $season->episodeCharacters()
            ->with(['translation'])
            ->get()
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
            ->keyBy('slug');
        $filters = Episode::webSearchFilters();

        if ($characters->isNotEmpty()) {
            $filters['character'] = [
                'title' => __('Character'),
                'type' => 'select',
                'options' => $characters->map(fn (Character $character) => $character->name)->all(),
                'selected' => null,
            ];
        }

        $searchTypes = [
            'all' => __('All'),
            EpisodeFillerKind::AnimeCanon => __('Anime Canon'),
            EpisodeFillerKind::MangaCanon => __('Manga Canon'),
            EpisodeFillerKind::MixedCanonFiller => __('Mixed Canon/Filler'),
            EpisodeFillerKind::Filler => __('Filler'),
        ];

        $criteria = SearchCriteria::fromRequest(
            $request,
            filters: $filters,
            orders: Episode::webSearchOrders(),
            searchTypes: $searchTypes,
        );

        return view('season.episodes', [
            'anime' => $anime,
            'season' => $season,
            'criteria' => $criteria,
            'query' => $request->safe()->except('page'),
            'searchTypes' => $searchTypes,
            'characterSlug' => $characters->get($criteria->filter['character']['selected'] ?? '')?->slug,
            'canUpdateEpisodes' => $anime->tvdb_id != null && $anime->season_count == 1,
        ]);
    }

    /**
     * Send the visitor to a random episode of a season.
     *
     * @param Season $season
     *
     * @return RedirectResponse
     */
    public function randomEpisode(Season $season): RedirectResponse
    {
        $episode = Episode::where('season_id', '=', $season->id)
            ->withoutGlobalScopes()
            ->inRandomOrder()
            ->first();

        if ($episode === null) {
            return back();
        }

        return to_route('episodes.details', $episode);
    }
}
