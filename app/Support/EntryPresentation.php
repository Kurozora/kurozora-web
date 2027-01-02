<?php

namespace App\Support;

use App\Enums\MediaCollection;
use App\Enums\TvRating;
use App\Models\Anime;
use App\Models\Chapter;
use App\Models\Character;
use App\Models\Episode;
use App\Models\Franchise;
use App\Models\Game;
use App\Models\LiveAction;
use App\Models\Genre;
use App\Models\Manga;
use App\Models\Person;
use App\Models\Media;
use App\Models\Platform;
use App\Models\Player;
use App\Models\Provider;
use App\Models\Season;
use App\Models\Song;
use App\Models\Studio;
use App\Models\Tag;
use App\Models\Theme;
use App\Models\Volume;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

final class EntryPresentation
{
    /**
     * The SQL expressions that hold a person's name.
     */
    const array PERSON_NAMES = [
        "CONCAT_WS(', ', last_name, first_name)",
        "CONCAT_WS(' ', first_name, last_name)",
        "CONCAT_WS('', family_name, given_name)",
    ];

    /**
     * Whether an entry's TV rating is above the one the viewer prefers.
     *
     * @param Model|null $entry
     *
     * @return bool
     */
    public static function isAboveViewerTvRating(?Model $entry): bool
    {
        $preferredTvRating = request()->tvRating();

        if ($entry instanceof Volume || $entry instanceof Chapter) {
            $entry = $entry->relationLoaded('manga') ? $entry->manga : null;
        }

        if ($entry === null || $preferredTvRating <= 0 || $preferredTvRating >= TvRating::R18 || !method_exists($entry, 'getTvRatingColumn')) {
            return false;
        }

        $entryTvRating = $entry->getAttributes()[$entry->getTvRatingColumn()] ?? null;

        return $entryTvRating !== null && (int) $entryTvRating > $preferredTvRating;
    }

    /**
     * The eager loads that bring a record's images of the collection.
     *
     * @param string $collection
     *
     * @return array
     */
    public static function withImages(string $collection): array
    {
        return [
            'media' => fn ($query) => $query->where('collection_name', '=', $collection)->orderBy('order_column'),
        ];
    }

    /**
     * The address of the smallest copy of a record's first image in the collection.
     *
     * @param Model|null $model
     * @param string     $collection
     * @param string     $placeholder The name of the placeholder image used when there's none.
     *
     * @return string
     */
    public static function firstImage(?Model $model, string $collection, string $placeholder): string
    {
        $media = $model?->relationLoaded('media')
            ? $model->getRelation('media')->firstWhere('collection_name', $collection)
            : null;

        return $media instanceof Media
            ? $media->smallestCopyUrl()
            : asset('images/placeholders/' . $placeholder . '.webp');
    }

    /**
     * The kind and year of a title.
     *
     * @param Model $title
     *
     * @return string
     */
    public static function titleDetail(Model $title): string
    {
        $year = $title->getAttribute('started_at')?->year ?? $title->getAttribute('published_at')?->year;

        return $year === null
            ? __(class_basename($title))
            : __(':x · :y', ['x' => __(class_basename($title)), 'y' => $year]);
    }

    /**
     * The titles of a kind whose title contains the search.
     *
     * @param string $modelClass
     * @param string $search
     * @param array  $excludedIDs
     * @param int    $limit
     *
     * @return array Each title's name, detail line and poster by ID.
     */
    public static function titleMatches(string $modelClass, string $search, array $excludedIDs, int $limit): array
    {
        $search = trim($search);

        if (mb_strlen($search) < 2) {
            return [];
        }

        return self::whereNameMatches($modelClass::query(), $search, ['original_title'], ['title'])
            ->with(['translation', ...self::withImages(MediaCollection::Poster)])
            ->whereKeyNot($excludedIDs)
            ->limit($limit)
            ->get()
            ->mapWithKeys(fn (Model $title) => [$title->getKey() => [
                'label' => $title->title,
                'detail' => self::titleDetail($title),
                'image' => self::firstImage($title, MediaCollection::Poster, 'anime_poster'),
                'shape' => 'poster',
                'isNSFW' => self::isAboveViewerTvRating($title),
            ]])
            ->all();
    }

    /**
     * Narrows a query to the closest and most viewed records whose names contain the search.
     *
     * @param Builder $query
     * @param string  $search
     * @param array   $expressions        The SQL expressions on the record's table that hold a name.
     * @param array   $translatedColumns  The columns on the record's translations table that hold a name.
     *
     * @return Builder
     */
    public static function whereNameMatches(Builder $query, string $search, array $expressions, array $translatedColumns = []): Builder
    {
        $model = $query->getModel();
        $prefix = addcslashes($search, '%_\\') . '%';
        $like = '%' . $prefix;
        $rank = fn (string $expression) => "case when {$expression} = ? then 0 when {$expression} like ? then 1 else 2 end as match_rank";
        $rankedNames = [];

        foreach ($expressions as $expression) {
            $rankedNames[] = DB::table($model->getTable())
                ->distinct()
                ->selectRaw($model->getKeyName() . ' as match_id, ' . $rank($expression), [$search, $prefix])
                ->whereRaw("{$expression} like ?", [$like]);
        }

        foreach ($translatedColumns as $column) {
            $rankedNames[] = DB::table($model->translations()->getRelated()->getTable())
                ->distinct()
                ->selectRaw($model->getTranslationRelationKey() . ' as match_id, ' . $rank($column), [$search, $prefix])
                ->where($column, 'like', $like);
        }

        if ($query->getQuery()->columns === null) {
            $query->select($model->qualifyColumn('*'));
        }

        return $query
            ->joinSub(collect($rankedNames)->reduce(fn (?QueryBuilder $union, QueryBuilder $rankedName) => $union?->unionAll($rankedName) ?? $rankedName), 'matches', 'matches.match_id', '=', $model->getQualifiedKeyName())
            ->groupBy($model->getQualifiedKeyName())
            ->orderByRaw('min(matches.match_rank)')
            ->orderByDesc($model->qualifyColumn('view_count'));
    }

    /**
     * An anime, season or episode as a row in a list of picks.
     *
     * @param Model $entry
     *
     * @return array The entry's name, detail line and picture.
     */
    public static function pickerRow(Model $entry): array
    {
        return ['isNSFW' => self::isAboveViewerTvRating($entry), ...match (true) {
            $entry instanceof Person => [
                'label' => (string) $entry->full_name,
                'detail' => trim($entry->family_name . $entry->given_name) ?: __('Person'),
                'image' => self::firstImage($entry, MediaCollection::Profile, 'person_poster'),
                'shape' => 'circle',
            ],
            $entry instanceof Character => [
                'label' => (string) $entry->name,
                'detail' => __('Character'),
                'image' => self::firstImage($entry, MediaCollection::Profile, 'person_poster'),
                'shape' => 'circle',
            ],
            $entry instanceof Studio => [
                'label' => (string) $entry->name,
                'detail' => (string) $entry->type?->description,
                'image' => self::firstImage($entry, MediaCollection::Profile, 'studio_profile'),
                'shape' => 'circle',
            ],
            $entry instanceof Franchise => [
                'label' => (string) $entry->name,
                'detail' => __('Franchise'),
                'image' => self::firstImage($entry, MediaCollection::Symbol, 'empty'),
                'shape' => 'square',
            ],
            $entry instanceof Genre, $entry instanceof Theme => [
                'label' => (string) $entry->name,
                'detail' => $entry instanceof Genre ? __('Genre') : __('Theme'),
                'image' => self::firstImage($entry, MediaCollection::Symbol, 'empty'),
                'shape' => 'square',
            ],
            $entry instanceof Tag => [
                'label' => (string) $entry->name,
                'detail' => (string) $entry->description,
                'image' => self::firstImage($entry, MediaCollection::Symbol, 'empty'),
                'shape' => 'square',
            ],
            $entry instanceof Provider, $entry instanceof Player => [
                'label' => (string) $entry->original_name,
                'detail' => $entry instanceof Provider ? __('Provider') : __('Player'),
                'image' => self::firstImage($entry, MediaCollection::Logo, 'empty'),
                'shape' => 'square',
            ],
            $entry instanceof Season => [
                'label' => (string) $entry->title,
                'detail' => __('Season :x', ['x' => $entry->number]),
                'image' => self::firstImage($entry, MediaCollection::Poster, 'anime_poster'),
                'shape' => 'poster',
            ],
            $entry instanceof Volume => [
                'label' => (string) $entry->display_title,
                'detail' => $entry->published_on === null ? $entry->name : __(':x · :y', ['x' => $entry->name, 'y' => $entry->published_on->format()]),
                'image' => self::firstImage($entry, MediaCollection::Poster, 'anime_poster'),
                'shape' => 'poster',
            ],
            $entry instanceof Chapter => [
                'label' => (string) $entry->display_title,
                'detail' => $entry->published_on === null ? $entry->name : __(':x · :y', ['x' => $entry->name, 'y' => $entry->published_on->format()]),
                'image' => self::firstImage(null, MediaCollection::Banner, 'episode_banner'),
                'shape' => 'banner',
            ],
            $entry instanceof Episode => [
                'label' => (string) $entry->title,
                'detail' => __('Episode :x · :y', ['x' => $entry->number_total, 'y' => $entry->started_at?->inUserTimezone()->isoFormat('ll') ?? __('Not aired yet')]),
                'image' => self::firstImage($entry, MediaCollection::Banner, 'episode_banner'),
                'shape' => 'banner',
            ],
            $entry instanceof Song => [
                'label' => (string) ($entry->title ?? $entry->original_title),
                'detail' => $entry->artist ?: __('Unknown artist'),
                'image' => self::firstImage($entry, MediaCollection::Artwork, 'music_album'),
                'shape' => 'square',
            ],
            default => [
                'label' => (string) $entry->getAttribute('title'),
                'detail' => self::titleDetail($entry),
                'image' => self::firstImage($entry, MediaCollection::Poster, 'anime_poster'),
                'shape' => 'poster',
            ],
        }];
    }

    /**
     * The seasons or episodes of the entry's anime whose title or number matches the search.
     *
     * @param Model  $entry
     * @param string $search
     * @param int    $limit
     *
     * @return array Each sibling's name, detail line and picture by ID.
     */
    public static function siblingMatches(Model $entry, string $search, int $limit): array
    {
        if ($entry instanceof Volume || $entry instanceof Chapter) {
            return self::mangaSiblingMatches($entry, $search, $limit);
        }

        $search = trim($search);
        $animeID = $entry instanceof Season ? $entry->anime_id : $entry->season()->withoutGlobalScopes()->value('anime_id');
        $like = '%' . addcslashes($search, '%_\\') . '%';
        $query = $entry instanceof Season
            ? Season::withoutGlobalScopes()->where('anime_id', '=', $animeID)->orderBy('number')
            : Episode::withoutGlobalScopes()->whereIn('season_id', Season::withoutGlobalScopes()->where('anime_id', '=', $animeID)->select('id'))->orderBy('number_total');

        if ($search === '' && $entry instanceof Episode) {
            return [];
        }

        return $query->with(['translation', ...self::withImages($entry instanceof Season ? MediaCollection::Poster : MediaCollection::Banner)])
            ->whereNull('deleted_at')
            ->whereKeyNot($entry->getKey())
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query->whereTranslationLike('title', $like)
                ->when(ctype_digit($search), fn ($query) => $query->orWhere($entry instanceof Season ? 'number' : 'number_total', '=', (int) $search))))
            ->limit($limit)
            ->get()
            ->mapWithKeys(fn (Model $sibling) => [$sibling->getKey() => self::pickerRow($sibling)])
            ->all();
    }

    /**
     * The volumes or chapters beside the entry whose title or number matches the search.
     *
     * @param Volume|Chapter $entry
     * @param string         $search
     * @param int            $limit
     *
     * @return array Each sibling's name, detail line and picture by ID.
     */
    private static function mangaSiblingMatches(Volume|Chapter $entry, string $search, int $limit): array
    {
        $search = trim($search);
        $like = '%' . addcslashes($search, '%_\\') . '%';
        [$listColumn, $nameColumn] = $entry instanceof Volume ? ['manga_edition_id', 'label'] : ['manga_id', 'original_title'];

        return $entry::withoutGlobalScopes()
            ->with(self::eagerLoads($entry))
            ->where($listColumn, '=', $entry->getAttribute($listColumn))
            ->whereNull('deleted_at')
            ->whereKeyNot($entry->getKey())
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query->whereTranslationLike('title', $like)
                ->orWhere($nameColumn, 'like', $like)
                ->when(is_numeric($search), fn ($query) => $query->orWhere('number', '=', $search))))
            ->orderBy('number_total')
            ->limit($limit)
            ->get()
            ->mapWithKeys(fn (Model $sibling) => [$sibling->getKey() => self::pickerRow($sibling)])
            ->all();
    }

    /**
     * The episodes an episode can link to as its previous or next one.
     *
     * @param Episode $episode
     * @param string  $search
     * @param int     $limit
     *
     * @return array Each episode's name, detail line and picture by ID.
     */
    public static function episodeLinkMatches(Episode $episode, string $search, int $limit): array
    {
        $matches = self::siblingMatches($episode, $search, $limit);
        $search = trim($search);

        if (mb_strlen($search) < 2 || ctype_digit($search)) {
            return $matches;
        }

        $animeID = $episode->season()->withoutGlobalScopes()->value('anime_id');
        $otherAnime = self::whereNameMatches(Anime::query(), $search, ['original_title'], ['title'])
            ->with('translation')
            ->whereKeyNot($animeID)
            ->limit(3)
            ->get();

        // Another anime's first and last episodes, where a prequel ends and a sequel starts.
        foreach ($otherAnime as $anime) {
            $episodes = Episode::withoutGlobalScopes()
                ->with(['translation', ...self::withImages(MediaCollection::Banner)])
                ->whereIn('season_id', Season::withoutGlobalScopes()->where('anime_id', '=', $anime->id)->whereNull('deleted_at')->select('id'))
                ->whereNull('deleted_at');

            foreach (array_filter([(clone $episodes)->orderBy('number_total')->first(), (clone $episodes)->orderByDesc('number_total')->first()]) as $linkedEpisode) {
                $matches[$linkedEpisode->id] = [
                    'label' => (string) $linkedEpisode->title,
                    'detail' => __(':x · Episode :y', ['x' => $anime->title, 'y' => $linkedEpisode->number_total]),
                    'image' => self::firstImage($linkedEpisode, MediaCollection::Banner, 'episode_banner'),
                ];
            }
        }

        return array_slice($matches, 0, $limit, true);
    }

    /**
     * The entries of the same kind matching the search.
     *
     * @param Model  $entry
     * @param string $search
     * @param int    $limit
     *
     * @return array Each entry's name, detail line and picture by ID.
     */
    public static function entryMatches(Model $entry, string $search, int $limit): array
    {
        if ($entry instanceof Season || $entry instanceof Episode || $entry instanceof Volume || $entry instanceof Chapter) {
            return self::siblingMatches($entry, $search, $limit);
        }

        if (!$entry instanceof Person && !$entry instanceof Character && !$entry instanceof Song) {
            return self::titleMatches($entry::class, $search, [$entry->getKey()], $limit);
        }

        $search = trim($search);

        if (mb_strlen($search) < 2) {
            return [];
        }

        $query = match (true) {
            $entry instanceof Person => self::whereNameMatches(Person::query(), $search, self::PERSON_NAMES),
            $entry instanceof Song => self::whereNameMatches(Song::query(), $search, ['original_title', 'artist'], ['title']),
            default => self::whereNameMatches(Character::query(), $search, [], ['name']),
        };

        return $query->with(self::eagerLoads($entry))
            ->whereKeyNot($entry->getKey())
            ->limit($limit)
            ->get()
            ->mapWithKeys(fn (Model $match) => [$match->getKey() => self::pickerRow($match)])
            ->all();
    }

    /**
     * The relations an entry's picker row reads.
     *
     * @param Model $entry
     *
     * @return array
     */
    public static function eagerLoads(Model $entry): array
    {
        return match (true) {
            $entry instanceof Person => self::withImages(MediaCollection::Profile),
            $entry instanceof Character => ['translation', ...self::withImages(MediaCollection::Profile)],
            $entry instanceof Studio => self::withImages(MediaCollection::Profile),
            $entry instanceof Episode => ['translation', ...self::withImages(MediaCollection::Banner)],
            $entry instanceof Song => ['translation', ...self::withImages(MediaCollection::Artwork)],
            $entry instanceof Franchise, $entry instanceof Tag => [],
            $entry instanceof Genre, $entry instanceof Theme => self::withImages(MediaCollection::Symbol),
            $entry instanceof Provider, $entry instanceof Player => self::withImages(MediaCollection::Logo),
            $entry instanceof Chapter => ['translation', 'manga'],
            $entry instanceof Volume => ['translation', 'manga', ...self::withImages(MediaCollection::Poster)],
            default => ['translation', ...self::withImages(MediaCollection::Poster)],
        };
    }

    /**
     * The name an entry is shown by.
     *
     * @param Model|null $entry
     *
     * @return string|null
     */
    public static function displayName(?Model $entry): ?string
    {
        return match (true) {
            $entry === null => null,
            $entry instanceof Person => $entry->full_name,
            $entry instanceof Character => $entry->name,
            $entry instanceof Song => $entry->title ?? $entry->original_title,
            $entry instanceof Volume, $entry instanceof Chapter => $entry->display_title,
            default => $entry->getAttribute('title') ?? $entry->getAttribute('name') ?? $entry->getAttribute('original_name'),
        };
    }

    /**
     * Whether staff can delete and merge entries of the entry's kind.
     *
     * @param Model $entry
     *
     * @return bool
     */
    public static function isRemovable(Model $entry): bool
    {
        return $entry instanceof Anime || $entry instanceof Manga || $entry instanceof Game || $entry instanceof LiveAction || $entry instanceof Person || $entry instanceof Character || $entry instanceof Season || $entry instanceof Episode || $entry instanceof Song || $entry instanceof Volume || $entry instanceof Chapter;
    }

    /**
     * The kind of an entry as the edit dialogs word it.
     *
     * @param Model $entry
     *
     * @return string
     */
    public static function kind(Model $entry): string
    {
        return match (true) {
            $entry instanceof Manga => 'manga',
            $entry instanceof Game => 'game',
            $entry instanceof LiveAction => 'live-action',
            $entry instanceof Person => 'person',
            $entry instanceof Character => 'character',
            $entry instanceof Studio => 'studio',
            $entry instanceof Season => 'season',
            $entry instanceof Episode => 'episode',
            $entry instanceof Song => 'song',
            $entry instanceof Volume => 'volume',
            $entry instanceof Chapter => 'chapter',
            default => 'anime',
        };
    }

    /**
     * The helpers as callables for closures that describe entries.
     *
     * @return Closure[]
     */
    public static function callables(): array
    {
        return [self::withImages(...), self::firstImage(...), self::titleDetail(...)];
    }
}
