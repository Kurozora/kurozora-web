<?php

namespace App\Services;

use App\Enums\MediaCollection;
use App\Models\Anime;
use App\Models\Genre;
use App\Models\MediaRelation;
use App\Models\Relation;
use App\Scopes\TvRatingScope;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class AnimePremiereRanking
{
    /**
     * The highest TV rating a promoted premiere may carry.
     *
     * @var int
     */
    const int MAXIMUM_TV_RATING = 4;

    /**
     * The media types that count as premieres.
     *
     * @var array
     */
    const array FEATURED_MEDIA_TYPES = ['TV', 'ONA'];

    /**
     * The shortest episode, in seconds, of a promoted premiere.
     *
     * @var int
     */
    const int MINIMUM_EPISODE_DURATION = 600;

    /**
     * The genres a promoted premiere may not have.
     *
     * @var array
     */
    const array EXCLUDED_GENRES = ['Ecchi'];

    /**
     * The relations that lead from a premiere back through its franchise.
     *
     * @var array
     */
    const array FRANCHISE_RELATIONS = ['Prequel', 'Parent Story'];

    /**
     * The number of relation steps followed back through a franchise.
     *
     * @var int
     */
    const int FRANCHISE_DEPTH = 3;

    /**
     * The premieres between two dates from the best known franchises, one per franchise, best first.
     *
     * @param Carbon $from
     * @param Carbon $until
     * @param int $count
     *
     * @return Collection
     */
    public function top(Carbon $from, Carbon $until, int $count): Collection
    {
        $candidates = Anime::withoutGlobalScope(TvRatingScope::class)
            ->where('started_at', '>=', $from->toDateString())
            ->where('started_at', '<', $until->toDateString())
            ->where('is_nsfw', false)
            ->where('tv_rating_id', '<=', self::MAXIMUM_TV_RATING)
            ->where(function (Builder $query) {
                $query->whereNull('duration')
                    ->orWhere('duration', 0)
                    ->orWhere('duration', '>=', self::MINIMUM_EPISODE_DURATION);
            })
            ->whereHas('mediaType', function (Builder $query) {
                $query->whereIn('name', self::FEATURED_MEDIA_TYPES);
            })
            ->whereDoesntHave('genres', function (Builder $query) {
                $query->whereIn(Genre::TABLE_NAME . '.name', self::EXCLUDED_GENRES);
            })
            ->whereHas('media', function (Builder $query) {
                $query->where('collection_name', MediaCollection::Poster);
            })
            ->with(['media', 'translations'])
            ->withCount('library as library_count')
            ->get();

        $chains = $this->franchiseChains($candidates->modelKeys());
        $scores = $this->franchiseScores($candidates, $chains);

        $featured = [];
        $claimed = [];

        foreach ($candidates->sortByDesc(fn (Anime $anime): float => $scores[$anime->id]) as $anime) {
            $franchise = [$anime->id, ...$chains[$anime->id]];

            if (array_intersect($franchise, $claimed) !== []) {
                continue;
            }

            $featured[] = $anime;
            $claimed = [...$claimed, ...$franchise];

            if (count($featured) === $count) {
                break;
            }
        }

        return Collection::make($featured);
    }

    /**
     * Follow each anime's prequels back through its franchise, nearest first.
     *
     * @param array $animeIds
     *
     * @return array
     */
    public function franchiseChains(array $animeIds): array
    {
        $morphClass = (new Anime)->getMorphClass();
        $relationIds = Relation::whereIn('name', self::FRANCHISE_RELATIONS)->pluck('id');
        $chains = array_fill_keys($animeIds, []);
        $frontiers = array_combine($animeIds, array_map(fn (int $animeId): array => [$animeId], $animeIds));

        for ($step = 0; $step < self::FRANCHISE_DEPTH; $step++) {
            $frontierIds = array_values(array_unique(array_merge([], ...array_values($frontiers))));

            if ($frontierIds === []) {
                break;
            }

            $relations = MediaRelation::where('model_type', $morphClass)
                ->whereIn('model_id', $frontierIds)
                ->where('related_type', $morphClass)
                ->whereIn('relation_id', $relationIds)
                ->get(['model_id', 'related_id'])
                ->groupBy('model_id');

            foreach ($frontiers as $animeId => $frontier) {
                $next = [];

                foreach ($frontier as $frontierId) {
                    foreach ($relations->get($frontierId, []) as $relation) {
                        $relatedId = (int) $relation->related_id;

                        if ($relatedId !== $animeId && !in_array($relatedId, $chains[$animeId], true)) {
                            $chains[$animeId][] = $relatedId;
                            $next[] = $relatedId;
                        }
                    }
                }

                $frontiers[$animeId] = $next;
            }
        }

        return $chains;
    }

    /**
     * Score each anime by the library entries and page views of its franchise.
     *
     * @param Collection $candidates
     * @param array $chains
     *
     * @return array
     */
    protected function franchiseScores(Collection $candidates, array $chains): array
    {
        $related = Anime::withoutGlobalScope(TvRatingScope::class)
            ->whereKey(array_values(array_unique(array_merge([], ...array_values($chains)))))
            ->with('mediaStat')
            ->get(['id', 'view_count'])
            ->keyBy('id');

        $libraries = [];
        $views = [];

        foreach ($candidates as $anime) {
            $franchise = $related->only($chains[$anime->id]);

            $libraries[$anime->id] = max((int) $anime->library_count, (int) $franchise->max(fn (Anime $entry): int => (int) $entry->mediaStat?->model_count));
            $views[$anime->id] = max((int) $anime->view_count, (int) $franchise->max('view_count'));
        }

        $libraryScale = log(1 + max([1, ...$libraries]));
        $viewScale = log(1 + max([1, ...$views]));
        $scores = [];

        foreach ($libraries as $animeId => $library) {
            $scores[$animeId] = log(1 + $library) / $libraryScale + log(1 + $views[$animeId]) / $viewScale;
        }

        return $scores;
    }

    /**
     * The anime's English title.
     *
     * @param Anime $anime
     *
     * @return string
     */
    public function title(Anime $anime): string
    {
        return $anime->translate('en')?->title ?: (string) $anime->original_title;
    }

    /**
     * Split a title into the series name and the season or arc after it.
     *
     * @param string $title
     *
     * @return array
     */
    public function splitTitle(string $title): array
    {
        if (preg_match('/^(.+?)\s+((?:Season|Part|Cour)\s+\d+.*)$/u', $title, $matches)) {
            return [$matches[1], $matches[2]];
        }

        if (str_contains($title, ' - ')) {
            return array_map('trim', explode(' - ', $title, 2));
        }

        return [$title, null];
    }

    /**
     * The shorter names that begin a title.
     *
     * @param string $title
     * @param iterable $synonyms
     *
     * @return array
     */
    public function shortTitles(string $title, iterable $synonyms): array
    {
        $names = [];

        foreach ($synonyms as $synonym) {
            $synonym = trim((string) $synonym);
            $remainder = mb_substr($title, mb_strlen($synonym));

            if ($synonym !== '' && $remainder !== '' && mb_stripos($title, $synonym) === 0 && preg_match('/^[\s,:\-]/u', $remainder)) {
                $names[] = $synonym;
            }
        }

        return array_values(array_unique($names));
    }

    /**
     * The shortest name of the anime's series.
     *
     * @param Anime $anime
     *
     * @return string
     */
    public function seriesName(Anime $anime): string
    {
        [$title] = $this->splitTitle($this->title($anime));

        return collect($this->shortTitles($title, $anime->synonym_titles ?? []))
            ->sortBy(fn (string $name): int => mb_strlen($name))
            ->first() ?? $title;
    }

    /**
     * The moment the anime premieres in UTC.
     *
     * @param Anime $anime
     *
     * @return Carbon
     */
    public function premiereDate(Anime $anime): Carbon
    {
        return Carbon::parse($anime->started_at->toDateString(), 'Asia/Tokyo')
            ->setTimeFromTimeString($anime->air_time ?? '09:00')
            ->utc();
    }
}
