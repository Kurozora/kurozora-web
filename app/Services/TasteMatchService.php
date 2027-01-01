<?php

namespace App\Services;

use App\Enums\InCommonSection;
use App\Enums\RatingComparison;
use App\Enums\UserLibraryKind;
use App\Enums\UserLibraryStatus;
use App\Models\Anime;
use App\Models\Game;
use App\Models\Genre;
use App\Models\LiveAction;
use App\Models\Manga;
use App\Models\MediaGenre;
use App\Models\MediaRating;
use App\Models\User;
use App\Models\UserFavorite;
use App\Models\UserLibrary;
use App\Scopes\MorphTvRatingScope;
use App\Support\SearchCriteria;
use App\Traits\LoadsTitles;
use Collator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Collection;
use stdClass;

class TasteMatchService
{
    use LoadsTitles;

    /**
     * The library statuses of titles a user knows.
     *
     * @var array
     */
    const array KNOWN_STATUSES = [
        UserLibraryStatus::InProgress,
        UserLibraryStatus::Completed,
        UserLibraryStatus::OnHold,
        UserLibraryStatus::Dropped,
    ];

    /**
     * The fewest titles two users have in common to be compared.
     *
     * @var int
     */
    const int MINIMUM_TITLES = 5;

    /**
     * The lowest rating of a title a user loves.
     *
     * @var float
     */
    const float LOVED_RATING = 4.0;

    /**
     * The narrowest gap between two ratings that disagree.
     *
     * @var float
     */
    const float DISAGREEMENT_GAP = 2.0;

    /**
     * The most titles on a shelf.
     *
     * @var int
     */
    const int MAXIMUM_SHELF = 10;

    /**
     * The most disagreements in a card.
     *
     * @var int
     */
    const int MAXIMUM_DISAGREEMENTS = 3;

    /**
     * The user the viewer is compared with.
     *
     * @var User $user
     */
    protected User $user;

    /**
     * The titles both users know.
     *
     * @var Collection|null $common
     */
    protected ?Collection $common = null;

    /**
     * The titles only the user knows and loves.
     *
     * @var Collection|null $discoveries
     */
    protected ?Collection $discoveries = null;

    /**
     * Create a new service instance.
     *
     * @param User      $user
     * @param User|null $viewer
     */
    public function __construct(User $user, ?User $viewer)
    {
        $this->user = $user;
        $this->viewer = $viewer;
    }

    /**
     * Returns the comparison of two users for the rest of the request.
     *
     * @param User      $user
     * @param User|null $viewer
     *
     * @return self
     */
    public static function between(User $user, ?User $viewer): self
    {
        return once(fn () => new self($user, $viewer));
    }

    /**
     * The user the viewer is compared with.
     *
     * @return User
     */
    public function user(): User
    {
        return $this->user;
    }

    /**
     * Whether the viewer can be compared with the user.
     *
     * @return bool
     */
    public function isAvailable(): bool
    {
        return $this->viewer !== null
            && !$this->viewer->is($this->user)
            && $this->viewer->canInteractWith($this->user);
    }

    /**
     * Whether the users have enough in common to be compared.
     *
     * @return bool
     */
    public function hasMatch(): bool
    {
        return $this->count() >= self::MINIMUM_TITLES;
    }

    /**
     * The number of titles both users know.
     *
     * @return int
     */
    public function count(): int
    {
        return $this->common()->count();
    }

    /**
     * The number of titles both users rated alike.
     *
     * @return int
     */
    public function alikeCount(): int
    {
        return $this->common()
            ->filter(fn (stdClass $row) => $this->comparison($row)?->is(RatingComparison::Alike))
            ->count();
    }

    /**
     * What the users have in common in one sentence.
     *
     * @return string
     */
    public function summary(): string
    {
        $count = number_format($this->count());
        $alikeCount = $this->alikeCount();

        return $alikeCount > 0
            ? __(':x titles, and you rated :y of them alike', ['x' => $count, 'y' => number_format($alikeCount)])
            : __(':x titles', ['x' => $count]);
    }

    /**
     * The first titles both users know with the ones both love in front.
     *
     * @return Collection
     */
    public function shelf(): Collection
    {
        return $this->titles($this->common()->take(self::MAXIMUM_SHELF));
    }

    /**
     * The sections with their first entries.
     *
     * @return Collection
     */
    public function sections(): Collection
    {
        $sections = collect(InCommonSection::getInstances())
            ->values()
            ->map(function (InCommonSection $section) {
                $limit = $section->is(InCommonSection::Disagreements) ? self::MAXIMUM_DISAGREEMENTS : self::MAXIMUM_SHELF;
                $rows = $this->rows($section);

                return [
                    'section' => $section,
                    'rows' => $rows->take($limit),
                    'hasMore' => $rows->count() > $limit,
                ];
            });
        $entries = $this->entries($sections->flatMap(fn (array $section) => $section['rows'])->unique($this->reference(...)))
            ->keyBy(fn (array $entry) => $entry['title']::class . ':' . $entry['title']->id);

        return $sections
            ->map(fn (array $section) => [
                'section' => $section['section'],
                'entries' => $section['rows']
                    ->map(fn (stdClass $row) => $entries[$this->reference($row)] ?? null)
                    ->filter()
                    ->values(),
                'hasMore' => $section['hasMore'],
            ])
            ->filter(fn (array $section) => $section['entries']->isNotEmpty())
            ->values();
    }

    /**
     * The number of titles in each section keyed by its value.
     *
     * @return array
     */
    public function sectionCounts(): array
    {
        return collect(InCommonSection::getInstances())
            ->mapWithKeys(fn (InCommonSection $section) => [$section->value => $this->rows($section)->count()])
            ->all();
    }

    /**
     * The number of titles with each comparison keyed by its value.
     *
     * @param Collection $rows
     *
     * @return array
     */
    public function comparisonCounts(Collection $rows): array
    {
        $counts = $rows->countBy(fn (stdClass $row) => $this->comparison($row)->value ?? '');

        return collect(RatingComparison::getValues())
            ->mapWithKeys(fn (int $comparison) => [$comparison => $counts[$comparison] ?? 0])
            ->all();
    }

    /**
     * The filters of a section.
     *
     * @param InCommonSection $section
     *
     * @return array[]
     */
    public function filters(InCommonSection $section): array
    {
        $statuses = collect(self::KNOWN_STATUSES)
            ->mapWithKeys(fn (int $status) => [$status => UserLibraryStatus::getDescription($status)])
            ->all();
        $years = $this->years($section);
        $filters = [
            'kind' => [
                'title' => __('Type'),
                'type' => 'multiselect',
                'parameter' => 'type',
                'options' => [
                    UserLibraryKind::Anime => 'Anime',
                    UserLibraryKind::Manga => 'Manga',
                    UserLibraryKind::Novel => 'Novels',
                    UserLibraryKind::Game => 'Games',
                    UserLibraryKind::LiveAction => 'Live Action',
                ],
                'selected' => null,
            ],
        ];

        if ($section->isNot(InCommonSection::Discoveries)) {
            $filters['viewer_status'] = [
                'title' => __('Your Status'),
                'type' => 'multiselect',
                'options' => $statuses,
                'selected' => null,
            ];
        }

        $filters['status'] = [
            'title' => __(':x’s Status', ['x' => $this->user->username]),
            'type' => 'multiselect',
            'options' => $statuses,
            'selected' => null,
        ];
        $filters['genres:id'] = [
            'title' => __('Genres'),
            'type' => 'multiselect',
            'options' => Genre::sortByName(Genre::all())->pluck('name', 'id'),
            'selected' => null,
        ];
        $filters['favorites'] = [
            'title' => __('Favorites'),
            'type' => 'multiselect',
            'options' => $section->is(InCommonSection::Discoveries)
                ? ['user' => $this->user->username]
                : ['viewer' => __('You'), 'user' => $this->user->username],
            'selected' => null,
        ];
        $filters['year'] = [
            'title' => __('Year'),
            'type' => 'select',
            'options' => array_combine($years, $years),
            'selected' => null,
        ];

        return $filters;
    }

    /**
     * The years the titles of a section came out with the latest in front.
     *
     * @param InCommonSection $section
     *
     * @return int[]
     */
    public function years(InCommonSection $section): array
    {
        return $this->rows($section)
            ->pluck('year')
            ->filter()
            ->unique()
            ->sortDesc()
            ->values()
            ->all();
    }

    /**
     * The criteria the query string of the given request describes for a section.
     *
     * @param InCommonSection $section
     * @param Request         $request
     *
     * @return SearchCriteria
     */
    public function criteria(InCommonSection $section, Request $request): SearchCriteria
    {
        return SearchCriteria::fromRequest(
            $request,
            filters: $this->filters($section),
            orders: $this->orders($section),
        );
    }

    /**
     * The orders of a section.
     *
     * @param InCommonSection $section
     *
     * @return array[]
     */
    public function orders(InCommonSection $section): array
    {
        $highestFirst = ['Highest' => 'desc', 'Lowest' => 'asc'];
        $orders = [];

        if ($section->isNot(InCommonSection::Discoveries)) {
            $orders['difference'] = [
                'title' => __('Difference'),
                'options' => ['Biggest' => 'desc', 'Smallest' => 'asc'],
                'selected' => null,
            ];
            $orders['viewer_rating'] = [
                'title' => __('Your Rating'),
                'options' => $highestFirst,
                'selected' => null,
            ];
        }

        $orders['rating'] = [
            'title' => __(':x’s Rating', ['x' => $this->user->username]),
            'options' => $highestFirst,
            'selected' => null,
        ];
        $orders['title'] = [
            'title' => __('Title'),
            'options' => ['A-Z' => 'asc', 'Z-A' => 'desc'],
            'selected' => null,
        ];
        $orders['updated_at'] = [
            'title' => __('Last Updated'),
            'options' => ['Recent' => 'desc', 'Oldest' => 'asc'],
            'selected' => null,
        ];

        return $orders;
    }

    /**
     * The rows of a section that match the criteria in their order.
     *
     * @param InCommonSection $section
     * @param SearchCriteria  $criteria
     *
     * @return Collection
     */
    public function search(InCommonSection $section, SearchCriteria $criteria): Collection
    {
        $rows = $this->filtered($this->rows($section), $criteria);

        if ($criteria->search !== '') {
            $rows = $this->named($rows, $criteria->search);
        }

        return $this->ordered($rows->values(), $criteria->orders()[0] ?? null);
    }

    /**
     * The rows whose title is of one of the given library kinds, under their own keys.
     *
     * @param Collection $rows
     * @param string[]   $kinds
     *
     * @return Collection
     */
    protected function ofKinds(Collection $rows, array $kinds): Collection
    {
        return collect($kinds)->reduce(function (Collection $kept, string $kind) use ($rows) {
            $type = ProfileShowcaseService::TYPES[$kind];
            $typed = $rows->where('type', '=', $type);

            if (in_array($type, [LiveAction::class, Manga::class], true)) {
                $typed = $typed->whereIn('key', UserLibraryKind::constrain($type::withoutGlobalScopes(), (int) $kind)
                    ->whereKey($typed->pluck('key'))
                    ->pluck('id'));
            }

            return $kept->union($typed);
        }, collect());
    }

    /**
     * The rows with the given comparison.
     *
     * @param Collection            $rows
     * @param RatingComparison|null $comparison
     *
     * @return Collection
     */
    public function compared(Collection $rows, ?RatingComparison $comparison): Collection
    {
        if ($comparison === null) {
            return $rows;
        }

        return $rows->filter(fn (stdClass $row) => $this->comparison($row)?->is($comparison))
            ->values();
    }

    /**
     * A page of the entries of the given rows.
     *
     * @param Collection $rows
     * @param int        $perPage
     * @param int        $page
     *
     * @return Paginator
     */
    public function paginate(Collection $rows, int $perPage, int $page): Paginator
    {
        return new Paginator($this->entries($rows->slice(($page - 1) * $perPage, $perPage + 1)->values()), $perPage, $page);
    }

    /**
     * A random title of a section.
     *
     * @param InCommonSection $section
     *
     * @return Anime|Manga|Game|LiveAction|null
     */
    public function random(InCommonSection $section): Anime|Manga|Game|LiveAction|null
    {
        $rows = $this->rows($section);

        return $rows->isEmpty() ? null : $this->titles(collect([$rows->random()]))->first();
    }

    /**
     * The rows of a section.
     *
     * @param InCommonSection $section
     *
     * @return Collection
     */
    protected function rows(InCommonSection $section): Collection
    {
        return match ($section->value) {
            InCommonSection::Loved => $this->common()
                ->filter(fn (stdClass $row) => $this->isLovedByBoth($row))
                ->values(),
            InCommonSection::Disagreements => $this->common()
                ->filter(fn (stdClass $row) => $this->gap($row) >= self::DISAGREEMENT_GAP)
                ->sortByDesc(fn (stdClass $row) => $this->gap($row))
                ->values(),
            InCommonSection::Discoveries => $this->discoveries(),
            InCommonSection::Titles => $this->common(),
        };
    }

    /**
     * The rows that match the filters.
     *
     * @param Collection     $rows
     * @param SearchCriteria $criteria
     *
     * @return Collection
     */
    protected function filtered(Collection $rows, SearchCriteria $criteria): Collection
    {
        $selected = fn (string $filter) => $criteria->filter[$filter]['selected'] ?? null;

        if ($kinds = $selected('kind')) {
            $rows = $rows->diffKeys($this->ofKinds($rows, $kinds['exclude']));
            $rows = $kinds['include'] === [] ? $rows : $rows->intersectByKeys($this->ofKinds($rows, $kinds['include']));
        }

        foreach (['viewer_status', 'status'] as $column) {
            if ($statuses = $selected($column)) {
                $rows = $rows->filter(fn (stdClass $row) => $this->isKept((string) $row->$column, $statuses));
            }
        }

        if ($favorites = $selected('favorites')) {
            $rows = $rows->filter(function (stdClass $row) use ($favorites) {
                $owners = array_keys(array_filter(['viewer' => $row->viewer_favorite_id, 'user' => $row->favorite_id]));

                return array_diff($favorites['include'], $owners) === []
                    && array_intersect($favorites['exclude'], $owners) === [];
            });
        }

        if ($year = $selected('year')) {
            $rows = $rows->where('year', '=', (int) $year);
        }

        if ($genres = $selected('genres:id')) {
            $genreIDs = $this->genreIDs($rows, [...$genres['include'], ...$genres['exclude']]);
            $rows = $rows->filter(function (stdClass $row) use ($genreIDs, $genres) {
                $ownGenreIDs = $genreIDs[$this->reference($row)] ?? [];

                return ($genres['include'] === [] || array_intersect($genres['include'], $ownGenreIDs) !== [])
                    && array_intersect($genres['exclude'], $ownGenreIDs) === [];
            });
        }

        return $rows;
    }

    /**
     * Whether the selection keeps the value.
     *
     * @param string $value
     * @param array  $selection
     *
     * @return bool
     */
    protected function isKept(string $value, array $selection): bool
    {
        return ($selection['include'] === [] || in_array($value, $selection['include'], true))
            && !in_array($value, $selection['exclude'], true);
    }

    /**
     * The given genres of each title.
     *
     * @param Collection $rows
     * @param array      $genreIDs
     *
     * @return Collection
     */
    protected function genreIDs(Collection $rows, array $genreIDs): Collection
    {
        return $rows->groupBy('type')
            ->flatMap(fn (Collection $rows, string $type) => MediaGenre::where('model_type', '=', $type)
                ->whereIn('model_id', $rows->pluck('key'))
                ->whereIn('genre_id', $genreIDs)
                ->toBase()
                ->get(['model_type as type', 'model_id as key', 'genre_id']))
            ->groupBy($this->reference(...))
            ->map(fn (Collection $genres) => $genres->pluck('genre_id')->all());
    }

    /**
     * The rows whose titles match the given text.
     *
     * @param Collection $rows
     * @param string     $search
     *
     * @return Collection
     */
    protected function named(Collection $rows, string $search): Collection
    {
        preg_match_all('/(-?)(?:"([^"]+)"|([^\s"]+))/u', $search, $terms, PREG_SET_ORDER);

        $keys = $rows->groupBy('type')
            ->map(function (Collection $rows, string $type) use ($terms) {
                $query = $type::whereKey($rows->pluck('key'))->withoutIgnoreList();

                foreach ($terms as $term) {
                    $pattern = '%' . addcslashes($term[3] ?? $term[2], '%_\\') . '%';
                    $isNamed = fn (Builder $query) => $query->whereTranslationLike('title', $pattern)
                        ->orWhereLike($type::TABLE_NAME . '.original_title', $pattern);

                    $term[1] === '-' ? $query->whereNot($isNamed) : $query->where($isNamed);
                }

                return $query->pluck('id')->flip();
            });

        return $rows->filter(fn (stdClass $row) => isset($keys[$row->type][$row->key]));
    }

    /**
     * The rows in the given order with the ones without a value at the end.
     *
     * @param Collection $rows
     * @param array|null $order
     *
     * @return Collection
     */
    protected function ordered(Collection $rows, ?array $order): Collection
    {
        if ($order === null) {
            return $rows;
        }

        $isDescending = $order['direction'] === 'desc';

        if ($order['column'] === 'title') {
            $positions = $this->titlePositions($rows);
            $value = fn (stdClass $row) => $positions[$this->reference($row)] ?? null;
        } else {
            $value = fn (stdClass $row) => $order['column'] === 'difference' ? $this->gap($row) : $row->{$order['column']};
        }

        [$known, $unknown] = $rows->partition(fn (stdClass $row) => $value($row) !== null);

        return $known->sortBy($value, SORT_REGULAR, $isDescending)
            ->concat($unknown)
            ->values();
    }

    /**
     * The alphabetical position of each title.
     *
     * @param Collection $rows
     *
     * @return array
     */
    protected function titlePositions(Collection $rows): array
    {
        $names = [];

        foreach ($rows->groupBy('type') as $type => $typeRows) {
            $titles = $type::whereKey($typeRows->pluck('key'))
                ->withoutIgnoreList()
                ->with('translation')
                ->lazyById(500);

            foreach ($titles as $title) {
                $names[$type . ':' . $title->id] = $title->title;
            }
        }

        new Collator(app()->getLocale())->asort($names);

        return array_flip(array_keys($names));
    }

    /**
     * The titles of the given rows with the opinions of both users.
     *
     * @param Collection $rows
     *
     * @return Collection
     */
    protected function entries(Collection $rows): Collection
    {
        $rowsByTitle = $rows->keyBy($this->reference(...));

        return $this->titles($rows)
            ->map(function (Anime|Manga|Game|LiveAction $title) use ($rowsByTitle) {
                $row = $rowsByTitle[$title::class . ':' . $title->id];

                return [
                    'title' => $title,
                    'rating' => $row->rating,
                    'viewerRating' => $row->viewer_rating,
                    'status' => $row->status,
                    'viewerStatus' => $row->viewer_status,
                    'isFavorited' => $row->favorite_id !== null,
                    'isViewerFavorited' => $row->viewer_favorite_id !== null,
                ];
            });
    }

    /**
     * The titles both users know with the ones both love in front.
     *
     * @return Collection
     */
    protected function common(): Collection
    {
        if ($this->common !== null) {
            return $this->common;
        }

        if (!$this->isAvailable()) {
            return $this->common = collect();
        }

        $rows = UserLibrary::where(UserLibrary::TABLE_NAME . '.user_id', '=', $this->user->id)
            ->whereIn(UserLibrary::TABLE_NAME . '.trackable_type', ProfileShowcaseService::TYPES)
            ->whereIn(UserLibrary::TABLE_NAME . '.status', self::KNOWN_STATUSES)
            ->where(UserLibrary::TABLE_NAME . '.is_hidden', '=', false)
            ->join(UserLibrary::TABLE_NAME . ' as viewer_libraries', function (JoinClause $join) {
                $join->on('viewer_libraries.trackable_type', '=', UserLibrary::TABLE_NAME . '.trackable_type')
                    ->on('viewer_libraries.trackable_id', '=', UserLibrary::TABLE_NAME . '.trackable_id')
                    ->where('viewer_libraries.user_id', '=', $this->viewer->id)
                    ->whereIn('viewer_libraries.status', self::KNOWN_STATUSES)
                    ->where('viewer_libraries.is_hidden', '=', false)
                    ->whereNull('viewer_libraries.deleted_at');
            })
            ->tap(fn (Builder $query) => $this->joinOpinions($query, 'user', $this->user))
            ->tap(fn (Builder $query) => $this->joinOpinions($query, 'viewer', $this->viewer))
            ->orderByDesc(UserLibrary::TABLE_NAME . '.updated_at')
            ->orderByDesc(UserLibrary::TABLE_NAME . '.id')
            ->toBase()
            ->get([
                UserLibrary::TABLE_NAME . '.trackable_type as type',
                UserLibrary::TABLE_NAME . '.trackable_id as key',
                UserLibrary::TABLE_NAME . '.status as status',
                UserLibrary::TABLE_NAME . '.updated_at as updated_at',
                'viewer_libraries.status as viewer_status',
                'viewer_libraries.updated_at as viewer_updated_at',
                'user_ratings.rating as rating',
                'viewer_ratings.rating as viewer_rating',
                'user_favorites_joined.id as favorite_id',
                'viewer_favorites_joined.id as viewer_favorite_id',
            ])
            ->each(function (stdClass $row) {
                $row->updated_at = max($row->updated_at, $row->viewer_updated_at);
            });

        return $this->common = $this->visible($rows)
            ->sortByDesc(fn (stdClass $row) => [$this->isLovedByBoth($row), $this->enthusiasm($row)])
            ->values();
    }

    /**
     * Joins the ratings and favorites of a user to the library.
     *
     * @param Builder $query
     * @param string  $name
     * @param User    $user
     *
     * @return void
     */
    protected function joinOpinions(Builder $query, string $name, User $user): void
    {
        $ratings = $name . '_ratings';
        $favorites = $name . '_favorites_joined';

        $query
            ->leftJoin(MediaRating::TABLE_NAME . ' as ' . $ratings, function (JoinClause $join) use ($ratings, $user) {
                $join->on($ratings . '.model_type', '=', UserLibrary::TABLE_NAME . '.trackable_type')
                    ->on($ratings . '.model_id', '=', UserLibrary::TABLE_NAME . '.trackable_id')
                    ->where($ratings . '.user_id', '=', $user->id)
                    ->where($ratings . '.rating', '>', 0);
            })
            ->leftJoin(UserFavorite::TABLE_NAME . ' as ' . $favorites, function (JoinClause $join) use ($favorites, $user) {
                $join->on($favorites . '.favorable_type', '=', UserLibrary::TABLE_NAME . '.trackable_type')
                    ->on($favorites . '.favorable_id', '=', UserLibrary::TABLE_NAME . '.trackable_id')
                    ->where($favorites . '.user_id', '=', $user->id);
            });
    }

    /**
     * The titles the user loves that the viewer has no opinion about.
     *
     * @return Collection
     */
    protected function discoveries(): Collection
    {
        if ($this->discoveries !== null) {
            return $this->discoveries;
        }

        if (!$this->isAvailable()) {
            return $this->discoveries = collect();
        }

        $ratings = MediaRating::withoutGlobalScope(MorphTvRatingScope::class)
            ->where('user_id', '=', $this->user->id)
            ->whereIn('model_type', ProfileShowcaseService::TYPES)
            ->where('rating', '>', 0)
            ->tap(fn (Builder $query) => $this->whereNewToViewer($query, 'model'))
            ->orderByDesc('rating')
            ->orderByDesc('id')
            ->toBase()
            ->get(['model_type as type', 'model_id as key', 'rating'])
            ->keyBy($this->reference(...));

        $favorites = $this->user->favorites()
            ->whereIn('favorable_type', ProfileShowcaseService::TYPES)
            ->tap(fn (Builder $query) => $this->whereNewToViewer($query, 'favorable'))
            ->orderByDesc('id')
            ->toBase()
            ->get(['favorable_type as type', 'favorable_id as key', 'id as favorite_id'])
            ->keyBy($this->reference(...));

        $libraries = UserLibrary::where('user_id', '=', $this->user->id)
            ->whereIn('trackable_type', ProfileShowcaseService::TYPES)
            ->toBase()
            ->get(['trackable_type as type', 'trackable_id as key', 'status', 'updated_at'])
            ->keyBy($this->reference(...));

        $rows = $favorites
            ->union($ratings->where('rating', '>=', self::LOVED_RATING))
            ->map(fn (stdClass $row, string $reference) => (object) [
                'type' => $row->type,
                'key' => $row->key,
                'status' => $libraries[$reference]->status ?? null,
                'updated_at' => $libraries[$reference]->updated_at ?? null,
                'viewer_status' => null,
                'rating' => $ratings[$reference]->rating ?? null,
                'viewer_rating' => null,
                'favorite_id' => $favorites[$reference]->favorite_id ?? null,
                'viewer_favorite_id' => null,
            ])
            ->values();

        return $this->discoveries = $this->visible($rows);
    }

    /**
     * Leaves out titles the user hides and titles the viewer keeps or rated or favorited.
     *
     * @param Builder $query
     * @param string  $morphName
     *
     * @return void
     */
    protected function whereNewToViewer(Builder $query, string $morphName): void
    {
        $table = $query->getModel()->getTable();
        $type = $table . '.' . $morphName . '_type';
        $key = $table . '.' . $morphName . '_id';

        $query
            ->whereNotExists(UserLibrary::from(UserLibrary::TABLE_NAME . ' as hidden_libraries')
                ->withoutGlobalScopes()
                ->selectRaw('1')
                ->where('hidden_libraries.user_id', '=', $this->user->id)
                ->whereColumn('hidden_libraries.trackable_type', '=', $type)
                ->whereColumn('hidden_libraries.trackable_id', '=', $key)
                ->where('hidden_libraries.is_hidden', '=', true)
                ->whereNull('hidden_libraries.deleted_at'))
            ->whereNotExists(UserLibrary::from(UserLibrary::TABLE_NAME . ' as viewer_libraries')
                ->withoutGlobalScopes()
                ->selectRaw('1')
                ->where('viewer_libraries.user_id', '=', $this->viewer->id)
                ->whereColumn('viewer_libraries.trackable_type', '=', $type)
                ->whereColumn('viewer_libraries.trackable_id', '=', $key)
                ->whereNull('viewer_libraries.deleted_at'))
            ->whereNotExists(MediaRating::from(MediaRating::TABLE_NAME . ' as viewer_ratings')
                ->withoutGlobalScopes()
                ->selectRaw('1')
                ->where('viewer_ratings.user_id', '=', $this->viewer->id)
                ->whereColumn('viewer_ratings.model_type', '=', $type)
                ->whereColumn('viewer_ratings.model_id', '=', $key))
            ->whereNotExists(UserFavorite::from(UserFavorite::TABLE_NAME . ' as viewer_favorites')
                ->withoutGlobalScopes()
                ->selectRaw('1')
                ->where('viewer_favorites.user_id', '=', $this->viewer->id)
                ->whereColumn('viewer_favorites.favorable_type', '=', $type)
                ->whereColumn('viewer_favorites.favorable_id', '=', $key));
    }

    /**
     * The rows whose titles the viewer can see with the year of each title.
     *
     * @param Collection $rows
     *
     * @return Collection
     */
    protected function visible(Collection $rows): Collection
    {
        $dates = $rows->groupBy('type')
            ->map(fn (Collection $rows, string $type) => $type::whereKey($rows->pluck('key'))
                ->withoutIgnoreList()
                ->toBase()
                ->pluck($type === Game::class ? 'published_at' : 'started_at', 'id')
                ->all());

        return $rows
            ->filter(fn (stdClass $row) => array_key_exists($row->key, $dates[$row->type]))
            ->each(function (stdClass $row) use ($dates) {
                $row->year = (int) substr($dates[$row->type][$row->key] ?? '', 0, 4) ?: null;
                $row->rating = $row->rating === null ? null : (float) $row->rating;
                $row->viewer_rating = $row->viewer_rating === null ? null : (float) $row->viewer_rating;
            })
            ->values();
    }

    /**
     * What tells the title of the row apart from other titles.
     *
     * @param stdClass $row
     *
     * @return string
     */
    protected function reference(stdClass $row): string
    {
        return $row->type . ':' . $row->key;
    }

    /**
     * Whether both users love the title.
     *
     * @param stdClass $row
     *
     * @return bool
     */
    protected function isLovedByBoth(stdClass $row): bool
    {
        return ($row->favorite_id !== null || $row->rating >= self::LOVED_RATING)
            && ($row->viewer_favorite_id !== null || $row->viewer_rating >= self::LOVED_RATING)
            && ($this->gap($row) ?? 0) < self::DISAGREEMENT_GAP;
    }

    /**
     * The ratings of both users added up with a favorite in place of a missing rating.
     *
     * @param stdClass $row
     *
     * @return float
     */
    protected function enthusiasm(stdClass $row): float
    {
        $rating = $row->rating ?? ($row->favorite_id === null ? 0 : MediaRating::MAX_RATING_VALUE);
        $viewerRating = $row->viewer_rating ?? ($row->viewer_favorite_id === null ? 0 : MediaRating::MAX_RATING_VALUE);

        return $rating + $viewerRating;
    }

    /**
     * How the rating of the viewer compares with the rating of the user.
     *
     * @param stdClass $row
     *
     * @return RatingComparison|null
     */
    protected function comparison(stdClass $row): ?RatingComparison
    {
        $gap = $this->gap($row);

        return match (true) {
            $gap === null => null,
            $gap === 0.0 => RatingComparison::Alike(),
            $row->viewer_rating > $row->rating => RatingComparison::Higher(),
            default => RatingComparison::Lower(),
        };
    }

    /**
     * The gap between the ratings of both users.
     *
     * @param stdClass $row
     *
     * @return float|null
     */
    protected function gap(stdClass $row): ?float
    {
        if ($row->rating === null || $row->viewer_rating === null) {
            return null;
        }

        return round(abs($row->rating - $row->viewer_rating), 1);
    }
}
