<?php

namespace App\Support;

use App\Enums\UserLibraryKind;
use App\Enums\UserLibraryStatus;
use App\Models\Manga;
use App\Models\MediaRating;
use App\Models\MediaStat;
use App\Models\User;
use App\Models\UserLibrary;
use App\Scopes\IgnoreListScope;
use App\Scopes\TvRatingScope;
use Closure;
use Illuminate\Contracts\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\Pagination\Paginator as PaginatorContract;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Pagination\LengthAwarePaginator as ConcreteLengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Jaybizzle\CrawlerDetect\CrawlerDetect;
use Laravel\Scout\Builder as ScoutBuilder;
use Laravel\Scout\SearchableScope;

final class SearchIndex
{
    /**
     * The class of the searched model.
     *
     * @var string $modelClass
     */
    protected string $modelClass;

    /**
     * The criteria the results match.
     *
     * @var SearchCriteria $criteria
     */
    protected SearchCriteria $criteria;

    /**
     * The query the plain index starts from.
     *
     * @var EloquentBuilder|Relation|null $base
     */
    protected EloquentBuilder|Relation|null $base = null;

    /**
     * The eager loads the results need.
     *
     * @var Closure|null $hydrate
     */
    protected ?Closure $hydrate = null;

    /**
     * The constraints of the plain index query.
     *
     * @var Closure[] $indexHooks
     */
    protected array $indexHooks = [];

    /**
     * The constraints of the search engine query.
     *
     * @var Closure[] $searchHooks
     */
    protected array $searchHooks = [];

    /**
     * The search engine filters every search carries.
     *
     * @var array $wheres
     */
    protected array $wheres = [];

    /**
     * The column the alphabetical index reads.
     *
     * @var string $letterColumn
     */
    protected string $letterColumn = 'original_title';

    /**
     * The translation relation the alphabetical index reads through.
     *
     * @var string|null $letterRelation
     */
    protected ?string $letterRelation = null;

    /**
     * The search engine attribute the search type filters.
     *
     * @var string|null $typeColumn
     */
    protected ?string $typeColumn = 'media_type_id';

    /**
     * The constraint the plain index applies for the search type.
     *
     * @var Closure|null $typeConstraint
     */
    protected ?Closure $typeConstraint = null;

    /**
     * The user whose library the results are limited to.
     *
     * @var User|null $libraryUser
     */
    protected ?User $libraryUser = null;

    /**
     * The library statuses the results are limited to.
     *
     * @var array $libraryStatuses
     */
    protected array $libraryStatuses = [];

    /**
     * The user whose library entries are left out of the results.
     *
     * @var User|null $excludedLibraryUser
     */
    protected ?User $excludedLibraryUser = null;

    /**
     * The library statuses left out of the results.
     *
     * @var array $excludedLibraryStatuses
     */
    protected array $excludedLibraryStatuses = [];

    /**
     * The media types left out of the results.
     *
     * @var int[] $excludedTypes
     */
    protected array $excludedTypes = [];

    /**
     * Whether hidden library entries are left out.
     *
     * @var bool $excludesHidden
     */
    protected bool $excludesHidden = false;

    /**
     * Whether the search engine answers even without criteria.
     *
     * @var bool $searchesAlways
     */
    protected bool $searchesAlways = false;

    /**
     * Creates an index of the given model matching the given criteria.
     *
     * @param string         $modelClass
     * @param SearchCriteria $criteria
     */
    public function __construct(string $modelClass, SearchCriteria $criteria)
    {
        $this->modelClass = $modelClass;
        $this->criteria = $criteria;
    }

    /**
     * Starts the plain index from the given query.
     *
     * @param EloquentBuilder|Relation $query
     *
     * @return self
     */
    public function from(EloquentBuilder|Relation $query): self
    {
        $this->base = $query;

        return $this;
    }

    /**
     * Eager loads the results with the given callback.
     *
     * @param Closure $callback
     *
     * @return self
     */
    public function hydrate(Closure $callback): self
    {
        $this->hydrate = $callback;

        return $this;
    }

    /**
     * Constrains the plain index query with the given callback.
     *
     * @param Closure $callback
     *
     * @return self
     */
    public function index(Closure $callback): self
    {
        $this->indexHooks[] = $callback;

        return $this;
    }

    /**
     * Constrains the search engine query with the given callback.
     *
     * @param Closure $callback
     *
     * @return self
     */
    public function search(Closure $callback): self
    {
        $this->searchHooks[] = $callback;

        return $this;
    }

    /**
     * Filters every search on the given attribute.
     *
     * @param string $attribute
     * @param mixed  $value
     *
     * @return self
     */
    public function where(string $attribute, mixed $value): self
    {
        $this->wheres[$attribute] = $value;

        return $this;
    }

    /**
     * Limits the results to the given library kind.
     *
     * @param int $kind
     *
     * @return self
     */
    public function libraryKind(int $kind): self
    {
        $this->index(fn (EloquentBuilder|Relation $query) => UserLibraryKind::constrain($query, $kind));

        return $this->modelClass === Manga::class
            ? $this->excludingTypes(Manga::typesOutsideKind($kind))
            : $this;
    }

    /**
     * Leaves the given media types out of every search.
     *
     * @param int[] $types
     *
     * @return self
     */
    protected function excludingTypes(array $types): self
    {
        $this->excludedTypes = $types;

        return $this;
    }

    /**
     * Reads the alphabetical index from the given column.
     *
     * @param string      $column
     * @param string|null $relation
     *
     * @return self
     */
    public function letter(string $column, ?string $relation = null): self
    {
        $this->letterColumn = $column;
        $this->letterRelation = $relation;

        return $this;
    }

    /**
     * Filters the search type on the given attribute.
     *
     * @param string|null  $column
     * @param Closure|null $constraint
     *
     * @return self
     */
    public function type(?string $column, ?Closure $constraint = null): self
    {
        $this->typeColumn = $column;
        $this->typeConstraint = $constraint;

        return $this;
    }

    /**
     * Limits the results to the given user's library.
     *
     * @param User  $user
     * @param array $statuses
     * @param bool  $excludeHidden
     *
     * @return self
     */
    public function library(User $user, array $statuses = [], bool $excludeHidden = false): self
    {
        $this->libraryUser = $user;
        $this->libraryStatuses = $statuses;
        $this->excludesHidden = $excludeHidden;

        return $this;
    }

    /**
     * Applies the library statuses of the criteria to the given user's library.
     *
     * @param User|null $user
     *
     * @return self
     */
    public function matchLibraryStatuses(?User $user): self
    {
        if ($user === null) {
            return $this;
        }

        if (!empty($this->criteria->libraryStatuses())) {
            $this->library($user, $this->criteria->libraryStatuses());
        }

        if (!empty($this->criteria->excludedLibraryStatuses())) {
            $this->excludedLibraryUser = $user;
            $this->excludedLibraryStatuses = $this->criteria->excludedLibraryStatuses();
        }

        return $this;
    }

    /**
     * Answers from the search engine even without criteria.
     *
     * @return self
     */
    public function withoutIndex(): self
    {
        $this->searchesAlways = true;

        return $this;
    }

    /**
     * Paginates the results.
     *
     * @return LengthAwarePaginator
     */
    public function paginate(): LengthAwarePaginator
    {
        if ($this->usesIndex()) {
            return $this->indexQuery()
                ->paginate($this->criteria->perPage);
        }

        if ($this->libraryUser !== null && $this->libraryOrder() !== null) {
            return $this->paginateOrderedLibrary($this->libraryOrder());
        }

        if ($this->libraryUser !== null) {
            return $this->paginateLibrary();
        }

        return $this->paginateSearch();
    }

    /**
     * Paginates the results without counting them in the database.
     *
     * @return PaginatorContract
     */
    public function simplePaginate(): PaginatorContract
    {
        if ($this->usesIndex()) {
            return $this->indexQuery()
                ->simplePaginate($this->criteria->perPage);
        }

        return $this->paginate();
    }

    /**
     * Every result.
     *
     * @return Collection
     */
    public function get(): Collection
    {
        if ($this->usesIndex()) {
            return $this->indexQuery()->get();
        }

        return $this->searchQuery()
            ->take($this->modelClass::count())
            ->get();
    }

    /**
     * The keys of every result.
     *
     * @return array
     */
    public function keys(): array
    {
        if ($this->usesIndex()) {
            return $this->indexQuery()
                ->pluck($this->modelClass::TABLE_NAME . '.id')
                ->all();
        }

        $query = $this->searchQuery();

        if ($this->libraryUser !== null) {
            $libraryIds = $this->libraryIds();

            if (empty($libraryIds)) {
                return [];
            }

            $query->whereIn('id', $libraryIds);
        }

        return $query
            ->take($this->modelClass::count())
            ->keys()
            ->all();
    }

    /**
     * Whether the plain index answers the criteria.
     *
     * @return bool
     */
    protected function usesIndex(): bool
    {
        return !$this->searchesAlways && !$this->criteria->needsSearch();
    }

    /**
     * The plain index query with the type and letter applied.
     *
     * @return EloquentBuilder|Relation
     */
    protected function indexQuery(): EloquentBuilder|Relation
    {
        $query = $this->base ?? $this->modelClass::query();

        if ($this->libraryUser !== null) {
            $query = $this->libraryUser
                ->whereTracked($this->modelClass)
                ->withoutIgnoreList()
                ->when($this->excludesHidden, function ($query) {
                    $query->where(UserLibrary::TABLE_NAME . '.is_hidden', '=', false);
                })
                ->wherePivotIn('status', $this->libraryStatuses);
        }

        if ($this->excludedLibraryUser !== null) {
            $query->whereNotIn($this->modelClass::TABLE_NAME . '.id', $this->excludedLibraryIds());
        }

        if ($this->hydrate !== null) {
            $query->tap($this->hydrate);
        }

        if ($this->criteria->typeValue !== null && $this->typeConstraint !== null) {
            ($this->typeConstraint)($query, $this->criteria->typeValue);
        } elseif ($this->criteria->typeValue !== null && $this->typeColumn !== null) {
            $query->where($this->typeColumn, '=', $this->criteria->typeValue);
        }

        if ($this->criteria->letter !== '') {
            $this->constrainLetter($query);
        }

        foreach ($this->indexHooks as $hook) {
            $query->tap($hook);
        }

        return $query;
    }

    /**
     * The search engine query with the filters, orders, type and letter applied.
     *
     * @return ScoutBuilder
     */
    protected function searchQuery(): ScoutBuilder
    {
        [$wheres, $whereIns, $whereNotIns] = $this->engineFilters();

        $query = $this->modelClass::search($this->criteria->search);
        $query->wheres = $wheres;
        $query->whereIns = $whereIns;
        $query->whereNotIns = $whereNotIns;
        $query->orders = $this->engineOrders($query);

        if ($this->hydrate !== null) {
            $query->query($this->hydrate);
        }

        foreach ($this->searchHooks as $hook) {
            $hook($query);
        }

        return $query;
    }

    /**
     * The selected orders, with titles sorted by their natural sort key.
     *
     * @param ScoutBuilder $query
     *
     * @return array
     */
    protected function engineOrders(ScoutBuilder $query): array
    {
        $sortableAttributes = config('scout.meilisearch.index-settings.' . $query->model->getTable() . '.sortableAttributes', []);

        $orders = array_filter($this->criteria->orders(), fn (array $order) => !in_array($order['column'], OrderOptions::LIBRARY_ORDERS, true));

        return array_map(function (array $order) use ($sortableAttributes) {
            if ($order['column'] === 'title' && in_array('title_sort', $sortableAttributes, true)) {
                $order['column'] = 'title_sort';
            }

            return $order;
        }, array_values($orders));
    }

    /**
     * The selected order that needs the user's library.
     *
     * @return array|null
     */
    protected function libraryOrder(): ?array
    {
        return array_find($this->criteria->orders(), fn (array $order) => in_array($order['column'], OrderOptions::LIBRARY_ORDERS, true));
    }

    /**
     * Paginates the user's library in the given order.
     *
     * @param array $order
     *
     * @return LengthAwarePaginator
     */
    protected function paginateOrderedLibrary(array $order): LengthAwarePaginator
    {
        $orderedIds = $this->orderedLibraryIds($order);

        if (empty($orderedIds)) {
            return $this->emptyPaginator();
        }

        if ($this->criteria->search !== '' || !empty(array_filter($this->engineFilters()))) {
            $query = $this->searchQuery();
            $query->whereIns['id'] = isset($query->whereIns['id'])
                ? array_values(array_intersect($query->whereIns['id'], $orderedIds))
                : $orderedIds;

            if (empty($query->whereIns['id'])) {
                return $this->emptyPaginator();
            }

            $matchedIds = $query->take(count($orderedIds))
                ->keys()
                ->all();
            $orderedIds = array_values(array_intersect($orderedIds, $matchedIds));
        }

        $visibleIds = $this->modelClass::withoutIgnoreList()
            ->whereIn($this->modelClass::TABLE_NAME . '.id', $orderedIds)
            ->pluck($this->modelClass::TABLE_NAME . '.id')
            ->all();
        $orderedIds = array_values(array_intersect($orderedIds, $visibleIds));

        $page = max(1, Paginator::resolveCurrentPage());
        $perPage = $this->criteria->perPage;
        $pageIds = array_slice($orderedIds, ($page - 1) * $perPage, $perPage);

        $query = $this->modelClass::withoutIgnoreList()
            ->whereIn($this->modelClass::TABLE_NAME . '.id', $pageIds);

        if ($this->hydrate !== null) {
            $query->tap($this->hydrate);
        }

        $positions = array_flip($pageIds);

        return new ConcreteLengthAwarePaginator(
            $query->get()->sortBy(fn ($model) => $positions[$model->getKey()])->values(),
            count($orderedIds),
            $perPage,
            $page,
            ['path' => Paginator::resolveCurrentPath()],
        );
    }

    /**
     * The keys of the titles in the user's library in the given order, with unrated titles last.
     *
     * @param array $order
     *
     * @return array
     */
    protected function orderedLibraryIds(array $order): array
    {
        $library = UserLibrary::TABLE_NAME;
        $query = UserLibrary::where($library . '.user_id', '=', $this->libraryUser->id)
            ->where($library . '.trackable_type', '=', $this->modelClass)
            ->when(!empty($this->libraryStatuses), function ($query) use ($library) {
                $query->whereIn($library . '.status', $this->libraryStatuses);
            })
            ->when($this->excludesHidden, function ($query) use ($library) {
                $query->where($library . '.is_hidden', '=', false);
            });

        $column = match ($order['column']) {
            'rating_average' => MediaStat::TABLE_NAME . '.rating_average',
            'my_rating' => MediaRating::TABLE_NAME . '.rating',
            'updated_at' => $library . '.updated_at',
            default => $library . '.created_at',
        };

        if ($order['column'] === 'rating_average') {
            $query->leftJoin(MediaStat::TABLE_NAME, function (JoinClause $join) use ($library) {
                $join->on(MediaStat::TABLE_NAME . '.model_id', '=', $library . '.trackable_id')
                    ->where(MediaStat::TABLE_NAME . '.model_type', '=', $this->modelClass)
                    ->whereNull(MediaStat::TABLE_NAME . '.deleted_at');
            });
        } elseif ($order['column'] === 'my_rating') {
            $query->leftJoin(MediaRating::TABLE_NAME, function (JoinClause $join) use ($library) {
                $join->on(MediaRating::TABLE_NAME . '.model_id', '=', $library . '.trackable_id')
                    ->where(MediaRating::TABLE_NAME . '.model_type', '=', $this->modelClass)
                    ->where(MediaRating::TABLE_NAME . '.user_id', '=', auth()->id());
            });
        }

        if (in_array($order['column'], ['rating_average', 'my_rating'], true)) {
            $query->orderByRaw('COALESCE(' . $column . ', 0) = 0');
        }

        return $query->orderBy($column, $order['direction'])
            ->orderBy($library . '.id')
            ->pluck($library . '.trackable_id')
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Paginates the search results.
     *
     * @return LengthAwarePaginator
     */
    protected function paginateSearch(): LengthAwarePaginator
    {
        $query = $this->searchQuery();
        $scopeFilters = $this->scopeFilters($query);

        if ($scopeFilters === null) {
            return $query->paginate($this->criteria->perPage);
        }

        return $this->paginateFromEngine($query, $scopeFilters);
    }

    /**
     * Paginates the given search with the engine's total.
     *
     * @param ScoutBuilder $query
     * @param array        $scopeFilters
     *
     * @return LengthAwarePaginator
     */
    protected function paginateFromEngine(ScoutBuilder $query, array $scopeFilters): LengthAwarePaginator
    {
        [$wheres, $whereNotIns] = $scopeFilters;

        $query->wheres = array_merge($query->wheres, $wheres);

        foreach ($whereNotIns as $attribute => $values) {
            $query->whereNotIns[$attribute] = array_values(array_unique(array_merge($query->whereNotIns[$attribute] ?? [], $values)));
        }

        $engine = $query->model->searchableUsing();
        $page = max(1, Paginator::resolveCurrentPage());
        $perPage = $this->criteria->perPage;

        $rawResults = $engine->paginate($query, $perPage, $page);
        $models = $query->model->newCollection($engine->map($query, $rawResults, $query->model)->all());
        $total = $engine->getTotalCount($rawResults);
        $maxTotalHits = config('scout.meilisearch.index-settings.' . $query->model->getTable() . '.pagination.maxTotalHits', 1000);

        $paginator = new SearchPaginator(
            $models,
            $total,
            $perPage,
            $page,
            ['path' => Paginator::resolveCurrentPath()],
        );
        $paginator->hasUncountedResults = $total >= $maxTotalHits;

        return $paginator->appends('query', $query->query);
    }

    /**
     * The search engine filters standing in for the model's global scopes.
     *
     * @param ScoutBuilder $query
     *
     * @return array|null
     */
    protected function scopeFilters(ScoutBuilder $query): ?array
    {
        $probe = $this->modelClass::query();

        if ($this->hydrate !== null) {
            $probe->tap($this->hydrate);
        }

        if (!empty($probe->getQuery()->wheres)) {
            return null;
        }

        $model = $probe->getModel();
        $filterableAttributes = config('scout.meilisearch.index-settings.' . $model->getTable() . '.filterableAttributes', []);
        $activeScopes = array_diff(array_keys($model->getGlobalScopes()), $probe->removedScopes());
        $isCrawler = (new CrawlerDetect)->isCrawler();
        $wheres = [];
        $whereNotIns = [];

        foreach ($activeScopes as $scope) {
            if ($scope === SoftDeletingScope::class || $scope === SearchableScope::class) {
                continue;
            }

            if ($scope === TvRatingScope::class) {
                $preferredTvRating = request()->tvRating();
                $column = $model->getTvRatingColumn();

                if ($isCrawler || $preferredTvRating <= 0) {
                    continue;
                }

                if (isset($query->wheres[$column]) || !in_array($column, $filterableAttributes, true)) {
                    return null;
                }

                $wheres[$column] = ['<=', $preferredTvRating];
                continue;
            }

            if ($scope === IgnoreListScope::class) {
                $user = auth()->user();

                if ($isCrawler || $user === null) {
                    continue;
                }

                if (!in_array('id', $filterableAttributes, true)) {
                    return null;
                }

                $ignoredIds = UserLibrary::where('user_id', '=', $user->id)
                    ->where('trackable_type', '=', $model->getMorphClass())
                    ->where('status', '=', UserLibraryStatus::Ignored)
                    ->pluck('trackable_id')
                    ->all();

                if (!empty($ignoredIds)) {
                    $whereNotIns['id'] = $ignoredIds;
                }

                continue;
            }

            return null;
        }

        return [$wheres, $whereNotIns];
    }

    /**
     * Paginates the search results within the user's library.
     *
     * @return LengthAwarePaginator
     */
    protected function paginateLibrary(): LengthAwarePaginator
    {
        $libraryIds = $this->libraryIds();

        if (empty($libraryIds)) {
            return $this->emptyPaginator();
        }

        $query = $this->searchQuery();
        $query->whereIns['id'] = isset($query->whereIns['id'])
            ? array_values(array_intersect($query->whereIns['id'], $libraryIds))
            : $libraryIds;

        if (empty($query->whereIns['id'])) {
            return $this->emptyPaginator();
        }

        $scopeFilters = $this->scopeFilters($query);

        if ($scopeFilters === null) {
            return $this->paginateLibraryInMemory($libraryIds);
        }

        return $this->paginateFromEngine($query, $scopeFilters);
    }

    /**
     * Paginates the library matches after loading all of them.
     *
     * @param array $libraryIds
     *
     * @return LengthAwarePaginator
     */
    protected function paginateLibraryInMemory(array $libraryIds): LengthAwarePaginator
    {
        [$wheres, $whereIns, $whereNotIns] = $this->engineFilters();

        if ($this->criteria->search === '' && empty($wheres) && empty($whereIns) && empty($whereNotIns)) {
            $matchedIds = $libraryIds;
        } else {
            $librarySet = array_flip($libraryIds);
            $cap = (int) config('scout.library_search_relevance_cap', 10000);

            $search = $this->modelClass::search($this->criteria->search)
                ->options(['attributesToRetrieve' => ['id']]);
            $search->wheres = $wheres;
            $search->whereIns = $whereIns;
            $search->whereNotIns = $whereNotIns;

            foreach ($this->searchHooks as $hook) {
                $hook($search);
            }

            $matchedIds = [];

            foreach ($search->take($cap)->raw()['hits'] ?? [] as $hit) {
                $id = $hit['id'] ?? null;

                if ($id !== null && isset($librarySet[$id])) {
                    $matchedIds[] = $id;
                }
            }

            if (empty($matchedIds)) {
                return $this->emptyPaginator();
            }
        }

        $query = $this->modelClass::whereIn('id', $matchedIds);

        if ($this->hydrate !== null) {
            $query->tap($this->hydrate);
        }

        $models = $query->get()->keyBy('id');
        $orders = $this->criteria->orders();

        if (empty($orders)) {
            $sorted = collect($matchedIds)
                ->map(fn ($id) => $models->get($id))
                ->filter()
                ->values();
        } else {
            $sorted = $models->values();

            foreach (array_reverse($orders) as $order) {
                $sorted = $order['direction'] === 'asc'
                    ? $sorted->sortBy($order['column'])
                    : $sorted->sortByDesc($order['column']);
            }

            $sorted = $sorted->values();
        }

        $page = max(1, Paginator::resolveCurrentPage());
        $perPage = $this->criteria->perPage;

        return new ConcreteLengthAwarePaginator(
            $sorted->slice(($page - 1) * $perPage, $perPage)->values(),
            $sorted->count(),
            $perPage,
            $page,
            ['path' => Paginator::resolveCurrentPath()],
        );
    }

    /**
     * The search engine filters the criteria, the type and the letter describe.
     *
     * @return array
     */
    protected function engineFilters(): array
    {
        [$wheres, $whereIns, $whereNotIns] = $this->criteria->wheres();

        $wheres = array_merge($wheres, $this->wheres);

        if ($this->criteria->letter !== '') {
            $wheres['letter'] = $this->criteria->letter;
        }

        if ($this->criteria->typeValue !== null && $this->typeColumn !== null) {
            $wheres[$this->typeColumn] = $this->criteria->typeValue;
        }

        $excludedLibraryIds = $this->excludedLibraryIds();

        if (!empty($excludedLibraryIds)) {
            $whereNotIns['id'] = $excludedLibraryIds;
        }

        if (!empty($this->excludedTypes)) {
            $whereNotIns['media_type_id'] = array_values(array_unique([
                ...($whereNotIns['media_type_id'] ?? []),
                ...$this->excludedTypes,
            ]));
        }

        return [$wheres, $whereIns, $whereNotIns];
    }

    /**
     * The keys of the titles in the library the results are limited to.
     *
     * @return array
     */
    protected function libraryIds(): array
    {
        return UserLibrary::where('user_id', '=', $this->libraryUser->id)
            ->where('trackable_type', '=', $this->modelClass)
            ->when(!empty($this->libraryStatuses), function ($query) {
                $query->whereIn('status', $this->libraryStatuses);
            })
            ->when($this->excludesHidden, function ($query) {
                $query->where('is_hidden', '=', false);
            })
            ->pluck('trackable_id')
            ->all();
    }

    /**
     * The keys of the library titles left out of the results.
     *
     * @return array
     */
    protected function excludedLibraryIds(): array
    {
        if ($this->excludedLibraryUser === null) {
            return [];
        }

        return UserLibrary::where('user_id', '=', $this->excludedLibraryUser->id)
            ->where('trackable_type', '=', $this->modelClass)
            ->whereIn('status', $this->excludedLibraryStatuses)
            ->pluck('trackable_id')
            ->all();
    }

    /**
     * Limits the given query to the selected letter.
     *
     * @param EloquentBuilder|Relation $query
     *
     * @return void
     */
    protected function constrainLetter(EloquentBuilder|Relation $query): void
    {
        $letter = $this->criteria->letter;
        $column = $this->letterColumn;

        $constraint = function ($query) use ($letter, $column) {
            if ($letter === '.') {
                $query->whereRaw('(TRIM(' . $column . ') = \'\' OR TRIM(' . $column . ') REGEXP \'^[^a-zA-Z]\')');
            } else {
                $query->whereLike($column, $letter . '%');
            }
        };

        if ($this->letterRelation === null) {
            $constraint($query);
            return;
        }

        $query->whereRelation($this->letterRelation, function ($query) use ($constraint) {
            $query->where('locale', '=', 'en');
            $constraint($query);
        });
    }

    /**
     * A paginator without results.
     *
     * @return LengthAwarePaginator
     */
    protected function emptyPaginator(): LengthAwarePaginator
    {
        return new ConcreteLengthAwarePaginator(
            [],
            0,
            $this->criteria->perPage,
            max(1, Paginator::resolveCurrentPage()),
            ['path' => Paginator::resolveCurrentPath()],
        );
    }
}
