<?php

namespace App\Http\Controllers\Web;

use App\Events\ModelViewed;
use App\Http\Controllers\Controller;
use App\Http\Requests\GetSearchIndexRequest;
use App\Models\Anime;
use App\Models\Episode;
use App\Models\Post;
use App\Models\Video;
use App\Support\SearchCriteria;
use App\Support\SpoilerSubjects;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EpisodeController extends Controller
{
    /**
     * Show the episodes index.
     *
     * @param GetSearchIndexRequest $request
     *
     * @return Application|Factory|View
     */
    public function index(GetSearchIndexRequest $request): Application|Factory|View
    {
        $criteria = SearchCriteria::fromRequest(
            $request,
            filters: Episode::webSearchFilters(),
            orders: Episode::webSearchOrders(),
        );

        return view('episode.index', [
            'criteria' => $criteria,
            'query' => $request->safe()->except('page'),
        ]);
    }

    /**
     * Send the visitor to a random episode.
     *
     * @return RedirectResponse
     */
    public function random(): RedirectResponse
    {
        return to_route('episodes.details', Episode::randomFirst());
    }

    /**
     * Show an episode's page.
     *
     * @param Request $request
     * @param Episode $episode
     *
     * @return Application|Factory|View
     */
    public function show(Request $request, Episode $episode): Application|Factory|View
    {
        ModelViewed::dispatch($episode, $request->ip());

        $user = $request->user();

        $episode->loadMissing([
            'previousEpisode' => function (BelongsTo $belongsTo) {
                $belongsTo->withoutGlobalScopes();
            },
            'nextEpisode' => function (BelongsTo $belongsTo) {
                $belongsTo->withoutGlobalScopes()
                    ->with(['translation']);
            },
            'media',
            'mediaStat',
            'anime' => function (HasOneThrough $hasOneThrough) {
                $hasOneThrough->withoutGlobalScopes()
                    ->with([
                        'genres',
                        'media',
                        'studios',
                        'translation',
                        'orderedVideos',
                        'videos',
                    ]);
            },
            'season' => function (BelongsTo $query) {
                $query->withoutGlobalScopes()
                    ->with([
                        'media',
                        'translation',
                    ]);
            },
            'translation',
            'videos',
        ]);

        if ($user !== null) {
            $episode->loadMissing([
                'mediaRatings' => function ($query) use ($user) {
                    $query->where('user_id', '=', $user->id);
                },
            ])
                ->loadCount([
                    'userWatchedEpisodes as viewingsCount' => function ($query) use ($user) {
                        $query->where('user_id', $user->id)
                            ->completed();
                    },
                ]);
        } else {
            $episode->setRelation('mediaRatings', collect());
        }

        $anime = $episode->anime;
        $episode->season->setRelation('anime', $anime);

        $videoableAnime = $anime->withoutRelations()
            ->setRelation('media', $anime->media)
            ->setRelation('translation', $anime->translation);
        $videoable = $episode->withoutRelations()
            ->setRelation('media', $episode->media)
            ->setRelation('translation', $episode->translation)
            ->setRelation('anime', $videoableAnime);
        $videos = $episode->videos
            ->mapWithKeys(fn (Video $video) => [$video->source->key => $video->setRelation('videoable', $videoable)]);
        $fallbackVideo = $anime->orderedVideos->first()
            ?->setRelation('videoable', $videoableAnime);

        return view('episode.details', [
            'episode' => $episode,
            'anime' => $anime,
            'season' => $episode->season,
            'previousEpisode' => $episode->previousEpisode,
            'nextEpisode' => $episode->nextEpisode,
            'userRating' => $episode->mediaRatings,
            'isTracking' => $user !== null && $user->hasTracked($anime),
            'isReminded' => $user !== null && $user->hasReminded($anime),
            'videos' => $videos,
            'fallbackVideo' => $fallbackVideo,
            'defaultSource' => $videos->keys()->first(),
            'commentActivity' => $episode->commentActivity($user),
            'timestamp' => $request->integer('t'),
            'reviewBoxID' => str()->random(20),
            'ratingRestriction' => $user === null ? null : $episode->ratingRestriction(hasWatched: $episode->viewingsCount > 0),
            'schema' => $episode->toSchemaOrg(),
            'suggestedRefreshUrl' => route('episodes.section', [$episode, 'suggested-episodes'], false),
            'pageTitle' => $this->pageTitle($episode, $anime, $videos->isNotEmpty()),
            'metaDescription' => $this->metaDescription($episode, $anime, $videos->isNotEmpty()),
        ]);
    }

    /**
     * Show the posts about an episode.
     *
     * @param Request $request
     * @param Episode $episode
     *
     * @return Application|Factory|View
     */
    public function posts(Request $request, Episode $episode): Application|Factory|View
    {
        $episode->loadMissing(['translations', 'season.anime.translations', 'season.anime.media']);

        return view('episode.posts', [
            'episode' => $episode,
            'subject' => SpoilerSubjects::forClient($episode),
            'hasPosts' => Post::spoiling($episode, $request->user())->exists(),
        ]);
    }

    /**
     * The title of an episode's page.
     *
     * @param Episode $episode
     * @param Anime   $anime
     * @param bool    $hasVideo
     *
     * @return string
     */
    protected function pageTitle(Episode $episode, Anime $anime, bool $hasVideo): string
    {
        $replacements = ['x' => $anime->title, 'y' => $episode->number_total, 'z' => $episode->title];

        if ($episode->hasNumberedTitle()) {
            return $hasVideo
                ? __('Watch :x Episode :y', $replacements)
                : __(':x Episode :y', $replacements);
        }

        return $hasVideo
            ? __('Watch :x Episode :y — :z', $replacements)
            : __(':x Episode :y — :z', $replacements);
    }

    /**
     * The meta description of an episode's page.
     *
     * @param Episode $episode
     * @param Anime   $anime
     * @param bool    $hasVideo
     *
     * @return string
     */
    protected function metaDescription(Episode $episode, Anime $anime, bool $hasVideo): string
    {
        $replacements = ['x' => $anime->title, 'y' => $episode->number_total, 'z' => $episode->title, 'app' => config('app.name')];
        $synopsis = trim((string) $episode->synopsis);

        if ($hasVideo) {
            return trim(__('Watch :x episode :y for free on :app.', $replacements) . ' ' . $synopsis);
        }

        if ($synopsis !== '') {
            return $synopsis;
        }

        return $episode->hasNumberedTitle()
            ? __('Track :x episode :y, rate it and read what other fans think on :app.', $replacements)
            : __('Track :x episode :y, “:z”, rate it and read what other fans think on :app.', $replacements);
    }
}
