<?php

namespace App\Http\Controllers\API\v1;

use App\Enums\SearchScope;
use App\Enums\SearchType;
use App\Enums\UserLibraryKind;
use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\SearchPhrasesRequest;
use App\Http\Requests\SearchRequest;
use App\Http\Resources\AnimeResourceIdentity;
use App\Http\Resources\CharacterResourceIdentity;
use App\Http\Resources\EpisodeResourceIdentity;
use App\Http\Resources\PostResource;
use App\Http\Resources\GameResourceIdentity;
use App\Http\Resources\LiteratureResourceIdentity;
use App\Http\Resources\LiveActionResourceIdentity;
use App\Http\Resources\PersonResourceIdentity;
use App\Http\Resources\PlatformResourceIdentity;
use App\Http\Resources\SongResourceIdentity;
use App\Http\Resources\FranchiseResourceIdentity;
use App\Http\Resources\StudioResourceIdentity;
use App\Http\Resources\TagResourceIdentity;
use App\Http\Resources\ToolResourceIdentity;
use App\Http\Resources\UserResourceIdentity;
use App\Models\Anime;
use App\Models\Character;
use App\Models\Episode;
use App\Models\Post;
use App\Models\Franchise;
use App\Models\Game;
use App\Models\LiveAction;
use App\Models\Manga;
use App\Models\Person;
use App\Models\Platform;
use App\Models\SearchQuery;
use App\Models\Song;
use App\Models\Studio;
use App\Models\Tag;
use App\Models\Tool;
use App\Models\User;
use App\Models\UserLibrary;
use App\Scopes\IgnoreListScope;
use App\Support\DiscoverFeed;
use App\Support\IndexedValues;
use App\Support\ScheduleFilter;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Pagination\LengthAwarePaginator as ConcreteLengthAwarePaginator;
use Illuminate\Support\Collection;
use Laravel\Scout\Builder;
use Meilisearch\Exceptions\ExceptionInterface;
use Uri;

class SearchController extends Controller
{
    /**
     * The size of the top-ranked pool trending titles are sampled from.
     */
    private const int TRENDING_POOL_SIZE = 100;

    /**
     * The number of entries the discover feed returns.
     */
    private const int DISCOVER_COUNT = 15;

    /**
     * Retrieves search results of the given type.
     *
     * @param SearchRequest $request
     *
     * @return JsonResponse
     * @throws AuthenticationException
     */
    public function index(SearchRequest $request): JsonResponse
    {
        $data = $request->validated();
        $scope = $data['scope'];
        $types = $data['types'];

        if ($scope == SearchScope::Library && !auth()->check()) {
            throw new AuthenticationException('The request wasn’t accepted due to an issue with the credentials.');
        }

        $response = [];
        foreach ($types as $type) {
            switch ($type) {
                case SearchType::Characters:
                    $resource = Character::search($data['query'] ?? '');
                    $this->filter(Character::class, $request, $resource);
                    $this->order(Character::class, $request, $resource);
                    $resource = $resource->paginate($data['limit'] ?? 20)
                        ->appends($data);

                    $nextPageURL = $this->nextPageUrlFor($request, $resource, $type);

                    $response[SearchType::Characters] = [
                        'data' => CharacterResourceIdentity::collection($resource),
                        'next' => empty($nextPageURL) ? null : $nextPageURL
                    ];
                    break;
                case SearchType::Episodes:
                    $resource = Episode::search($data['query'] ?? '');
                    $this->filter(Episode::class, $request, $resource);
                    $this->order(Episode::class, $request, $resource);
                    $resource = $resource->paginate($data['limit'] ?? 20)
                        ->appends($data);

                    $nextPageURL = $this->nextPageUrlFor($request, $resource, $type);

                    $response[SearchType::Episodes] = [
                        'data' => EpisodeResourceIdentity::collection($resource),
                        'next' => empty($nextPageURL) ? null : $nextPageURL
                    ];
                    break;
                case SearchType::Games:
                    if ($scope == SearchScope::Library) {
                        $resource = $this->libraryScopedSearch(Game::class, $data['query'] ?? '', $request, $data['limit'] ?? 5);
                    } else {
                        $resource = Game::search($data['query'] ?? '');
                        $this->filter(Game::class, $request, $resource);
                        $this->order(Game::class, $request, $resource);
                        $resource = $resource->paginate($data['limit'] ?? 5)
                            ->appends($data);
                    }

                    $nextPageURL = $this->nextPageUrlFor($request, $resource, $type);

                    $response[SearchType::Games] = [
                        'data' => GameResourceIdentity::collection($resource),
                        'next' => empty($nextPageURL) ? null : $nextPageURL
                    ];
                    break;
                case SearchType::LiveAction:
                    if ($scope == SearchScope::Library) {
                        $resource = $this->libraryScopedSearch(LiveAction::class, $data['query'] ?? '', $request, $data['limit'] ?? 5);
                    } else {
                        $resource = LiveAction::search($data['query'] ?? '');
                        $this->filter(LiveAction::class, $request, $resource);
                        $this->order(LiveAction::class, $request, $resource);
                        $resource = $resource->paginate($data['limit'] ?? 5)
                            ->appends($data);
                    }

                    $nextPageURL = $this->nextPageUrlFor($request, $resource, $type);

                    $response[SearchType::LiveAction] = [
                        'data' => LiveActionResourceIdentity::collection($resource),
                        'next' => empty($nextPageURL) ? null : $nextPageURL
                    ];
                    break;
                case SearchType::Literatures:
                case SearchType::Novels:
                    if ($scope == SearchScope::Library) {
                        $resource = $this->libraryScopedSearch(Manga::class, $data['query'] ?? '', $request, $data['limit'] ?? 5, $type);
                    } else {
                        $resource = Manga::search($data['query'] ?? '');
                        $this->limitToKind($type, $resource);
                        $this->filter(Manga::class, $request, $resource);
                        $this->order(Manga::class, $request, $resource);
                        $resource = $resource->paginate($data['limit'] ?? 5)
                            ->appends($data);
                    }

                    $nextPageURL = $this->nextPageUrlFor($request, $resource, $type);

                    $response[$type] = [
                        'data' => LiteratureResourceIdentity::collection($resource),
                        'next' => empty($nextPageURL) ? null : $nextPageURL
                    ];
                    break;
                case SearchType::People:
                    $resource = Person::search($data['query'] ?? '');
                    $this->filter(Person::class, $request, $resource);
                    $this->order(Person::class, $request, $resource);
                    $resource = $resource->paginate($data['limit'] ?? 5)
                        ->appends($data);

                    $nextPageURL = $this->nextPageUrlFor($request, $resource, $type);

                    $response[SearchType::People] = [
                        'data' => PersonResourceIdentity::collection($resource),
                        'next' => empty($nextPageURL) ? null : $nextPageURL
                    ];
                    break;
                case SearchType::Shows:
                    if ($scope == SearchScope::Library) {
                        $resource = $this->libraryScopedSearch(Anime::class, $data['query'] ?? '', $request, $data['limit'] ?? 5);
                    } else {
                        $resource = Anime::search($data['query'] ?? '');
                        $this->filter(Anime::class, $request, $resource);
                        $this->order(Anime::class, $request, $resource);
                        $resource = $resource->simplePaginate($data['limit'] ?? 5)
                            ->appends($data);
                    }

                    $nextPageURL = $this->nextPageUrlFor($request, $resource, $type);

                    $response[SearchType::Shows] = [
                        'data' => AnimeResourceIdentity::collection($resource),
                        'next' => empty($nextPageURL) ? null : $nextPageURL
                    ];
                    break;
                case SearchType::Songs:
                    $resource = Song::search($data['query'] ?? '');
                    $this->filter(Song::class, $request, $resource);
                    $this->order(Song::class, $request, $resource);
                    $resource = $resource->paginate($data['limit'] ?? 5)
                        ->appends($data);

                    $nextPageURL = $this->nextPageUrlFor($request, $resource, $type);

                    $response[SearchType::Songs] = [
                        'data' => SongResourceIdentity::collection($resource),
                        'next' => empty($nextPageURL) ? null : $nextPageURL
                    ];
                    break;
                case SearchType::Studios:
                    $resource = Studio::search($data['query'] ?? '');
                    $this->filter(Studio::class, $request, $resource);
                    $this->order(Studio::class, $request, $resource);
                    $resource = $resource->paginate($data['limit'] ?? 5)
                        ->appends($data);

                    $nextPageURL = $this->nextPageUrlFor($request, $resource, $type);

                    $response[SearchType::Studios] = [
                        'data' => StudioResourceIdentity::collection($resource),
                        'next' => empty($nextPageURL) ? null : $nextPageURL
                    ];
                    break;
                case SearchType::Platforms:
                    $resource = Platform::search($data['query'] ?? '');
                    $this->filter(Platform::class, $request, $resource);
                    $this->order(Platform::class, $request, $resource);
                    $resource = $resource->paginate($data['limit'] ?? 5)
                        ->appends($data);

                    $nextPageURL = $this->nextPageUrlFor($request, $resource, $type);

                    $response[SearchType::Platforms] = [
                        'data' => PlatformResourceIdentity::collection($resource),
                        'next' => empty($nextPageURL) ? null : $nextPageURL
                    ];
                    break;
                case SearchType::Tags:
                case SearchType::Franchises:
                case SearchType::Tools:
                    [$model, $identity] = match ($type) {
                        SearchType::Tags => [Tag::class, TagResourceIdentity::class],
                        SearchType::Franchises => [Franchise::class, FranchiseResourceIdentity::class],
                        SearchType::Tools => [Tool::class, ToolResourceIdentity::class],
                    };
                    $resource = $model::search($data['query'] ?? '')
                        ->paginate($data['limit'] ?? 5)
                        ->appends($data);

                    $nextPageURL = $this->nextPageUrlFor($request, $resource, $type);

                    $response[$type] = [
                        'data' => $identity::collection($resource),
                        'next' => empty($nextPageURL) ? null : $nextPageURL
                    ];
                    break;
                case SearchType::Posts:
                    $user = auth()->user();
                    $resource = Post::search($data['query'] ?? '')
                        ->query(function ($query) use ($user) {
                            $query->visibleTo($user)
                                ->forResource($user);
                        });
                    $this->filter(Post::class, $request, $resource);
                    $this->order(Post::class, $request, $resource);
                    $resource = $resource->paginate($data['limit'] ?? 5)
                        ->appends($data);

                    $nextPageURL = $this->nextPageUrlFor($request, $resource, $type);

                    $response[SearchType::Posts] = [
                        'data' => PostResource::collection($resource),
                        'next' => empty($nextPageURL) ? null : $nextPageURL
                    ];
                    break;
                case SearchType::Users:
                    $resource = User::search($data['query'] ?? '')
                        ->query(function ($query) {
                            $query->visibleTo(auth()->user());
                        });
                    $this->filter(User::class, $request, $resource);
                    $resource = $resource->paginate($data['limit'] ?? 5)
                        ->appends($data);

                    $nextPageURL = $this->nextPageUrlFor($request, $resource, $type);

                    $response[SearchType::Users] = [
                        'data' => UserResourceIdentity::collection($resource),
                        'next' => empty($nextPageURL) ? null : $nextPageURL
                    ];
                    break;
                default:
                    break;
            }
        }

        $isFirstPage = ($data['page'] ?? 1) == 1;

        if ($scope == SearchScope::Kurozora && $isFirstPage && !empty($data['query']) && collect($response)->contains(fn (array $result) => count($result['data']) > 0)) {
            SearchQuery::log($data['query']);
        }

        return JSONResult::success([
            'data' => $response
        ]);
    }

    /**
     * Keeps manga and novels apart for the clients that tell them apart.
     *
     * @param string  $type
     * @param Builder $resource
     *
     * @return void
     */
    private function limitToKind(string $type, Builder $resource): void
    {
        if ($type === SearchType::Novels || ($type === SearchType::Literatures && UserLibraryKind::separatesNovels())) {
            $resource->whereNotIn('media_type_id', Manga::typesOutsideKind(SearchType::libraryKind($type)));
        }
    }

    /**
     * Applies the requested order, or the most viewed first when browsing without a search.
     *
     * @param string        $model
     * @param SearchRequest $request
     * @param Builder       $resource
     *
     * @return void
     */
    private function order(string $model, SearchRequest $request, Builder $resource): void
    {
        $sortableAttributes = config('scout.meilisearch.index-settings.' . $model::TABLE_NAME . '.sortableAttributes', []);
        $sort = json_decode(base64_decode((string) $request->input('sort')), true);
        $orders = method_exists($model, 'webSearchOrders') ? $model::webSearchOrders() : [];

        foreach (is_array($sort) ? array_keys($orders) : [] as $column) {
            $direction = $sort[$column] ?? null;
            $indexedColumn = $column === 'title' && in_array('title_sort', $sortableAttributes, true) ? 'title_sort' : $column;

            if (in_array($direction, ['asc', 'desc'], true) && in_array($indexedColumn, $sortableAttributes, true)) {
                $resource->orderBy($indexedColumn, $direction);
                return;
            }
        }

        if (trim((string) $request->input('query')) === '' && in_array('view_count', $sortableAttributes, true)) {
            $resource->orderBy('view_count', 'desc');
        }
    }

    /**
     * Applies filter to the search request.
     *
     * @param               $model
     * @param SearchRequest $request
     * @param Builder       $resource
     *
     * @return void
     */
    private function filter($model, SearchRequest $request, Builder $resource)
    {
        $filters = $request->input('filter');

        if (empty($filters)) {
            return;
        }

        $filters = json_decode(base64_decode($filters), true);

        if (!is_array($filters)) {
            return;
        }

        $searchFilters = $model::searchFilters();
        $expressions = [];

        foreach ($filters as $key => $value) {
            if ($key === 'library_status') {
                $expressions = [...$expressions, ...$this->libraryStatusExpressions($model, $value)];
                continue;
            }

            if (!in_array($this->indexedField($key), $searchFilters, true)) {
                continue;
            }

            $expression = match ($key) {
                'air_day', 'publication_day' => $this->scheduleDayExpression($key, $value, $searchFilters),
                'air_time_part', 'publication_time_part' => $this->dayPartExpression($this->indexedField($key), $value),
                default => $this->attributeExpression($key, $value),
            };

            if (!empty($expression)) {
                $expressions[] = $expression;
            }
        }

        if (!empty($expressions)) {
            $resource->options([...$resource->options, 'filter' => implode(' AND ', $expressions)]);
        }
    }

    /**
     * Returns the indexed attribute a filter key reads.
     *
     * @param string $key
     *
     * @return string
     */
    private function indexedField(string $key): string
    {
        return match ($key) {
            'air_time_part' => 'air_time_minutes',
            'publication_time_part' => 'publication_time_minutes',
            default => $key,
        };
    }

    /**
     * Compiles a filter key into a Meilisearch expression.
     *
     * @param string $field
     * @param mixed  $value
     *
     * @return string|null
     */
    private function attributeExpression(string $field, mixed $value): ?string
    {
        if (!is_array($value)) {
            // Indexes store flags as booleans or as numbers.
            if (is_bool($value)) {
                return sprintf('%s IN [%s]', $field, $this->listValues([$value, (int) $value]));
            }

            if (is_string($value) && str_contains($value, ',')) {
                return sprintf('%s IN [%s]', $field, $this->listValues(array_map('trim', explode(',', $value))));
            }

            return sprintf('%s = %s', $field, $this->literal($value));
        }

        $clauses = [];

        if (!empty($value['include'])) {
            $clauses[] = sprintf('%s IN [%s]', $field, $this->listValues((array) $value['include']));
        }

        if (!empty($value['exclude'])) {
            $clauses[] = sprintf('%s NOT IN [%s]', $field, $this->listValues((array) $value['exclude']));
        }

        if (isset($value['from'])) {
            $clauses[] = sprintf('%s >= %d', $field, (int) $value['from']);
        }

        if (isset($value['to'])) {
            $clauses[] = sprintf('%s <= %d', $field, (int) $value['to']);
        }

        if (empty($clauses) && array_is_list($value) && !empty($value)) {
            $clauses[] = sprintf('%s IN [%s]', $field, $this->listValues($value));
        }

        return empty($clauses) ? null : '(' . implode(' AND ', $clauses) . ')';
    }

    /**
     * Compiles a library status filter into Meilisearch expressions.
     *
     * @param string $model
     * @param mixed  $value
     *
     * @return array
     */
    private function libraryStatusExpressions(string $model, mixed $value): array
    {
        if (!auth()->check() || !in_array($model, [Anime::class, Manga::class, Game::class, LiveAction::class], true)) {
            return [];
        }

        $expressions = [];

        foreach (['include' => 'IN', 'exclude' => 'NOT IN'] as $bucket => $operator) {
            $statuses = $this->bucketValues($value, $bucket);

            if (empty($statuses)) {
                continue;
            }

            $libraryIds = UserLibrary::where('user_id', auth()->id())
                ->where('trackable_type', $model)
                ->whereIn('status', $statuses)
                ->pluck('trackable_id')
                ->all();

            $expressions[] = sprintf('id %s [%s]', $operator, implode(', ', $libraryIds));
        }

        return $expressions;
    }

    /**
     * Compiles a weekday filter read in the requester's timezone.
     *
     * @param string $field
     * @param mixed  $value
     * @param array  $searchFilters
     *
     * @return string|null
     */
    private function scheduleDayExpression(string $field, mixed $value, array $searchFilters): ?string
    {
        $clauses = [];

        foreach (['include' => false, 'exclude' => true] as $bucket => $negated) {
            $expression = ScheduleFilter::days($field, $this->bucketValues($value, $bucket), $searchFilters);

            if ($expression !== null) {
                $clauses[] = ($negated ? 'NOT ' : '') . $expression;
            }
        }

        return empty($clauses) ? null : '(' . implode(' AND ', $clauses) . ')';
    }

    /**
     * Compiles a part of day filter read in the requester's timezone.
     *
     * @param string $timeField
     * @param mixed  $value
     *
     * @return string|null
     */
    private function dayPartExpression(string $timeField, mixed $value): ?string
    {
        $clauses = [];

        foreach (['include' => false, 'exclude' => true] as $bucket => $negated) {
            $expression = ScheduleFilter::dayParts($timeField, $this->bucketValues($value, $bucket));

            if ($expression !== null) {
                $clauses[] = ($negated ? 'NOT ' : '') . $expression;
            }
        }

        return empty($clauses) ? null : '(' . implode(' AND ', $clauses) . ')';
    }

    /**
     * Returns the values held in a filter's bucket.
     *
     * @param mixed  $value
     * @param string $bucket
     *
     * @return array
     */
    private function bucketValues(mixed $value, string $bucket): array
    {
        if (is_array($value)) {
            if (!empty($value[$bucket])) {
                return (array) $value[$bucket];
            }

            return $bucket === 'include' && array_is_list($value) ? $value : [];
        }

        return $bucket === 'include' && $value !== null ? [$value] : [];
    }

    /**
     * Returns the values written as a Meilisearch list.
     *
     * @param array $values
     *
     * @return string
     */
    private function listValues(array $values): string
    {
        return collect($values)
            ->map(fn ($value) => $this->literal($value))
            ->implode(', ');
    }

    /**
     * Returns the value written as a Meilisearch literal.
     *
     * @param mixed $value
     *
     * @return string
     */
    private function literal(mixed $value): string
    {
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }

        if (filter_var($value, FILTER_VALIDATE_INT) !== false) {
            return (string) (int) $value;
        }

        return '"' . addcslashes((string) $value, '"\\') . '"';
    }

    /**
     * Returns a list of search suggestions.
     *
     * @param SearchRequest $request
     *
     * @return JsonResponse
     * @throws AuthenticationException
     */
    public function suggestions(SearchRequest $request): JsonResponse
    {
        $data = $request->validated();
        $scope = $data['scope'];
        $types = $data['types'];
        $query = $data['query'];

        if ($scope == SearchScope::Library && !auth()->check()) {
            throw new AuthenticationException('The request wasn’t accepted due to an issue with the credentials.');
        }

        $response = collect();
        foreach ($types as $type) {
            switch ($type) {
                case SearchType::Characters:
                    $resource = trim($query) === ''
                        ? $this->trendingTitles(Character::class, 'name', $data['limit'] ?? 5)
                        : collect(Character::search($query)
                            ->take($data['limit'] ?? 5)
                            ->raw()['hits'])
                            ->map(function (array $item): ?string {
                                return $item['name'];
                            })
                            ->all();
                    $response = $response->merge($resource);
                    break;
                case SearchType::Episodes:
                    $resource = trim($query) === ''
                        ? $this->trendingTitles(Episode::class, 'title', $data['limit'] ?? 5)
                        : collect(Episode::search($query)
                            ->take($data['limit'] ?? 5)
                            ->raw()['hits'])
                            ->map(function (array $item): ?string {
                                return $item['title'];
                            })
                            ->all();
                    $response = $response->merge($resource);
                    break;
                case SearchType::Games:
                    if ($scope == SearchScope::Library) {
                        $resource = $this->libraryScopedSuggestions(Game::class, $data['query'] ?? '', $data['limit'] ?? 5);
                    } elseif (trim($query) === '') {
                        $resource = $this->trendingTitles(Game::class, 'title', $data['limit'] ?? 5);
                    } else {
                        $resource = collect(Game::search($query)
                            ->take($data['limit'] ?? 5)
                            ->raw()['hits'])
                            ->map(function (array $item): ?string {
                                return $item['title'];
                            })
                            ->toArray();
                    }

                    $response = $response->merge($resource);
                    break;
                case SearchType::LiveAction:
                    if ($scope == SearchScope::Library) {
                        $resource = $this->libraryScopedSuggestions(LiveAction::class, $data['query'] ?? '', $data['limit'] ?? 5);
                    } elseif (trim($query) === '') {
                        $resource = $this->trendingTitles(LiveAction::class, 'title', $data['limit'] ?? 5);
                    } else {
                        $resource = collect(LiveAction::search($query)
                            ->take($data['limit'] ?? 5)
                            ->raw()['hits'])
                            ->map(fn (array $item): ?string => $item['title'])
                            ->all();
                    }

                    $response = $response->merge($resource);
                    break;
                case SearchType::Literatures:
                case SearchType::Novels:
                    if ($scope == SearchScope::Library) {
                        $resource = $this->libraryScopedSuggestions(Manga::class, $data['query'] ?? '', $data['limit'] ?? 5, $type);
                    } elseif (trim($query) === '') {
                        $resource = $this->trendingTitles(Manga::class, 'title', $data['limit'] ?? 5, SearchType::libraryKind($type));
                    } else {
                        $resource = collect(Manga::search($query)
                            ->tap(fn (Builder $search) => $this->limitToKind($type, $search))
                            ->take($data['limit'] ?? 5)
                            ->raw()['hits'])
                            ->map(function (array $item): ?string {
                                return $item['title'];
                            })
                            ->toArray();
                    }

                    $response = $response->merge($resource);
                    break;
                case SearchType::People:
                    $resource = trim($query) === ''
                        ? $this->trendingTitles(Person::class, 'full_name', $data['limit'] ?? 5)
                        : collect(Person::search($query)
                            ->take($data['limit'] ?? 5)
                            ->raw()['hits'])
                            ->map(function (array $item): ?string {
                                return $item['full_name'];
                            })
                            ->all();
                    $response = $response->merge($resource);
                    break;
                case SearchType::Shows:
                    if ($scope == SearchScope::Library) {
                        $resource = $this->libraryScopedSuggestions(Anime::class, $query, $data['limit'] ?? 5);
                    } elseif (trim($query) === '') {
                        $resource = $this->trendingTitles(Anime::class, 'title', $data['limit'] ?? 5);
                    } else {
                        $resource = collect(Anime::search($query)
                            ->take($data['limit'] ?? 5)
                            ->raw()['hits'])
                            ->map(function (array $item): ?string {
                                return $item['title'];
                            });
                    }

                    $response = $response->merge($resource);
                    break;
                case SearchType::Songs:
                    $resource = trim($query) === ''
                        ? $this->trendingTitles(Song::class, 'title', $data['limit'] ?? 5)
                        : collect(Song::search($query)
                            ->raw()['hits'])
                            ->map(function (array $item): ?string {
                                return $item['title'];
                            })
                            ->all();
                    $response = $response->merge($resource);
                    break;
                case SearchType::Studios:
                    $resource = trim($query) === ''
                        ? $this->trendingTitles(Studio::class, 'name', $data['limit'] ?? 5)
                        : collect(Studio::search($query)
                            ->take($data['limit'] ?? 5)
                            ->raw()['hits'])
                            ->map(function (array $item): ?string {
                                return $item['name'];
                            })
                            ->all();
                    $response = $response->merge($resource);
                    break;
                case SearchType::Platforms:
                    $resource = collect(Platform::search($query)
                        ->take($data['limit'] ?? 5)
                        ->raw()['hits'])
                        ->map(fn (array $item): ?string => $item['name'] ?? $item['original_name'] ?? null);
                    $response = $response->merge($resource);
                    break;
                case SearchType::Tags:
                case SearchType::Franchises:
                case SearchType::Tools:
                    $model = match ($type) {
                        SearchType::Tags => Tag::class,
                        SearchType::Franchises => Franchise::class,
                        SearchType::Tools => Tool::class,
                    };
                    $resource = collect($model::search($query)
                        ->take($data['limit'] ?? 5)
                        ->raw()['hits'])
                        ->map(fn (array $item): ?string => $item['name']);
                    $response = $response->merge($resource);
                    break;
                case SearchType::Users:
                    $resource = collect(User::search($query)
                        ->take($data['limit'] ?? 5)
                        ->raw()['hits'])
                        ->map(function (array $item): ?string {
                            return $item['username'];
                        });
                    $response = $response->merge($resource);
                    break;
                default:
                    break;
            }
        }

        $response = $response->unique(function ($item) {
            return strtolower(trim($item));
        });

        if (trim($query) !== '') {
            $response = $response->sort(function ($a, $b) use ($query) {
                similar_text(strtolower(trim($a)), strtolower(trim($query)), $percentA);
                similar_text(strtolower(trim($b)), strtolower(trim($query)), $percentB);
                return $percentB <=> $percentA;
            });
        }

        $response = $response->values();

        return JSONResult::success([
            'data' => $response
        ]);
    }

    /** Returns a daily-reseeded random order of the top-ranked pool. */
    private function trendingPool(string $modelClass, ?int $libraryKind = null): Collection
    {
        $seed = now()->format('Y-m-d');

        $query = $modelClass::where('rank_total', '!=', 0)
            ->orderBy('rank_total')
            ->take(static::TRENDING_POOL_SIZE);

        if ($libraryKind !== null) {
            UserLibraryKind::constrain($query, $libraryKind);
        }

        if (method_exists($modelClass, 'translation')) {
            $query->with('translation');
        }

        return $query->get()
            ->sortBy(fn ($model) => md5($seed . '-' . $model->getKey()))
            ->values();
    }

    /** Returns the title-ish column of the first entries of a daily-reseeded random sample from the top-ranked pool. */
    private function trendingTitles(string $modelClass, string $column, int $limit, ?int $libraryKind = null): array
    {
        return $this->trendingPool($modelClass, $libraryKind)
            ->take($limit)
            ->map(fn ($model) => $model->{$column})
            ->filter()
            ->values()
            ->all();
    }

    /**
     * Returns the day's catalog entries to discover.
     *
     * @param SearchRequest $request
     *
     * @return JsonResponse
     */
    public function discover(SearchRequest $request): JsonResponse
    {
        $data = $request->validated();
        $limit = $data['limit'] ?? static::DISCOVER_COUNT;
        $offset = (int) $request->input('offset', 0);

        $identities = [
            Anime::class => AnimeResourceIdentity::class,
            Manga::class => LiteratureResourceIdentity::class,
            Game::class => GameResourceIdentity::class,
        ];

        $model = DiscoverFeed::model();
        $identity = $identities[$model];

        $ids = DiscoverFeed::ids($model, auth()->user());
        $page = array_slice($ids, $offset, $limit);
        $nextOffset = $offset + count($page);

        $response = array_map(fn (int $id) => new $identity($id), $page);

        $nextPageURL = null;
        if ($nextOffset < count($ids)) {
            $nextPageURL = str_replace($request->root(), '', $request->fullUrlWithQuery(['offset' => $nextOffset]));
        }

        return JSONResult::success([
            'data' => $response,
            'next' => $nextPageURL,
        ]);
    }

    /**
     * Returns the popular search phrases completing the given query.
     *
     * @param SearchPhrasesRequest $request
     *
     * @return JsonResponse
     */
    public function phrases(SearchPhrasesRequest $request): JsonResponse
    {
        $data = $request->validated();

        return JSONResult::success([
            'data' => SearchQuery::suggest($data['query'], $data['limit'] ?? 5),
        ]);
    }

    /**
     * Returns the values each search type can be filtered on.
     *
     * @return JsonResponse
     * @throws ExceptionInterface
     */
    public function filters(): JsonResponse
    {
        $mangaKind = UserLibraryKind::separatesNovels() ? UserLibraryKind::Manga : null;
        $values = IndexedValues::of([Anime::class, Manga::class, Game::class, LiveAction::class, Platform::class], $mangaKind);
        $novelValues = IndexedValues::of([Manga::class], UserLibraryKind::Novel)[Manga::class];

        return JSONResult::success([
            'data' => [
                SearchType::Shows => [
                    'mediaTypes' => $values[Anime::class]['media_type_id'],
                    'statuses' => $values[Anime::class]['status_id'],
                    'sources' => $values[Anime::class]['source_id'],
                    'genres' => $values[Anime::class]['genres.id'],
                    'themes' => $values[Anime::class]['themes.id'],
                    'audioLanguages' => $values[Anime::class]['audio_languages'],
                    'subtitleLanguages' => $values[Anime::class]['subtitle_languages'],
                    'countries' => $values[Anime::class]['country_id'],
                ],
                SearchType::Literatures => [
                    'mediaTypes' => $values[Manga::class]['media_type_id'],
                    'statuses' => $values[Manga::class]['status_id'],
                    'sources' => $values[Manga::class]['source_id'],
                    'genres' => $values[Manga::class]['genres.id'],
                    'themes' => $values[Manga::class]['themes.id'],
                    'textLanguages' => $values[Manga::class]['text_languages'],
                    'countries' => $values[Manga::class]['country_id'],
                ],
                SearchType::Novels => [
                    'mediaTypes' => $novelValues['media_type_id'],
                    'statuses' => $novelValues['status_id'],
                    'sources' => $novelValues['source_id'],
                    'genres' => $novelValues['genres.id'],
                    'themes' => $novelValues['themes.id'],
                    'textLanguages' => $novelValues['text_languages'],
                    'countries' => $novelValues['country_id'],
                ],
                SearchType::Games => [
                    'mediaTypes' => $values[Game::class]['media_type_id'],
                    'statuses' => $values[Game::class]['status_id'],
                    'sources' => $values[Game::class]['source_id'],
                    'genres' => $values[Game::class]['genres.id'],
                    'themes' => $values[Game::class]['themes.id'],
                    'audioLanguages' => $values[Game::class]['audio_languages'],
                    'subtitleLanguages' => $values[Game::class]['subtitle_languages'],
                    'interfaceLanguages' => $values[Game::class]['interface_languages'],
                    'countries' => $values[Game::class]['country_id'],
                ],
                SearchType::LiveAction => [
                    'mediaTypes' => $values[LiveAction::class]['media_type_id'],
                    'statuses' => $values[LiveAction::class]['status_id'],
                    'sources' => $values[LiveAction::class]['source_id'],
                    'genres' => $values[LiveAction::class]['genres.id'],
                    'themes' => $values[LiveAction::class]['themes.id'],
                    'audioLanguages' => $values[LiveAction::class]['audio_languages'],
                    'subtitleLanguages' => $values[LiveAction::class]['subtitle_languages'],
                    'countries' => $values[LiveAction::class]['country_id'],
                ],
                SearchType::Platforms => [
                    'generations' => $values[Platform::class]['generation'],
                ],
            ],
        ]);
    }

    /**
     * Generate the next page url for the given resource.
     *
     * @param SearchRequest                  $request
     * @param LengthAwarePaginator|Paginator $resource
     * @param string                         $type
     *
     * @return string|null
     */
    protected function nextPageUrlFor(SearchRequest $request, LengthAwarePaginator|Paginator $resource, string $type): ?string
    {
        $nexPageUrl = $resource->nextPageUrl();

        if (empty($nexPageUrl)) {
            return null;
        }

        $uri = Uri::of($nexPageUrl)
            ->withoutQuery(['types'])
            ->withQuery([
                'types' => [
                    $type
                ],
            ]);
        $path = $uri->path();
        $query = $uri->query()->value();
        return '/' . $path . '?' . $query;
    }

    /** Searches the user's library for the given trackable class. */
    protected function libraryScopedSearch(string $modelClass, string $query, SearchRequest $request, int $limit, string $type = ''): LengthAwarePaginator
    {
        $page = max(1, (int) $request->input('page', 1));
        $tvRating = $request->tvRating();

        $libraryIds = UserLibrary::where('user_id', auth()->id())
            ->where('trackable_type', $modelClass)
            ->pluck('trackable_id')
            ->all();

        if (empty($libraryIds)) {
            return $this->makeEmptyPaginator($request, $limit, $page);
        }

        $cap = 10000;

        $search = $modelClass::search($query)
            ->options(['attributesToRetrieve' => ['id']])
            ->whereIn('id', $libraryIds);
        $this->limitToKind($type, $search);
        $this->filter($modelClass, $request, $search);

        if ($tvRating > 0) {
            $search->where('tv_rating_id', ['<=', $tvRating]);
        }

        $hits = $search->take($cap)->raw()['hits'] ?? [];

        $matchedIds = array_column($hits, 'id');

        $total = count($matchedIds);
        $pageIds = array_slice($matchedIds, ($page - 1) * $limit, $limit);

        $items = collect();
        if (!empty($pageIds)) {
            $models = $modelClass::withoutGlobalScopes([IgnoreListScope::class])
                ->whereIn('id', $pageIds)
                ->get()
                ->keyBy('id');

            $items = collect($pageIds)
                ->map(fn ($id) => $models->get($id))
                ->filter()
                ->values();
        }

        $paginator = new ConcreteLengthAwarePaginator(
            $items,
            $total,
            $limit,
            $page,
            ['path' => $request->url()],
        );

        return $paginator->appends($request->validated());
    }

    /** Returns an empty paginator. */
    protected function makeEmptyPaginator(SearchRequest $request, int $limit, int $page): LengthAwarePaginator
    {
        $paginator = new ConcreteLengthAwarePaginator(
            [],
            0,
            $limit,
            $page,
            ['path' => $request->url()],
        );

        return $paginator->appends($request->validated());
    }

    /** Returns suggestion titles for the user's library. */
    protected function libraryScopedSuggestions(string $modelClass, string $query, int $limit, string $type = ''): array
    {
        $libraryIds = UserLibrary::where('user_id', auth()->id())
            ->where('trackable_type', $modelClass)
            ->pluck('trackable_id')
            ->all();

        if (empty($libraryIds)) {
            return [];
        }

        $librarySet = array_flip($libraryIds);
        $cap = 10000;
        $tvRating = request()->tvRating();

        $hits = $modelClass::search($query)
            ->options(['attributesToRetrieve' => ['id', 'title']])
            ->when($tvRating > 0, fn (Builder $search) => $search->where('tv_rating_id', ['<=', $tvRating]))
            ->tap(fn (Builder $search) => $this->limitToKind($type, $search))
            ->take($cap)
            ->raw()['hits'] ?? [];

        $titles = [];
        foreach ($hits as $hit) {
            $id = $hit['id'] ?? null;
            if ($id !== null && isset($librarySet[$id])) {
                $title = $hit['title'] ?? '';
                if ($title !== '') {
                    $titles[] = $title;
                    if (count($titles) >= $limit) {
                        break;
                    }
                }
            }
        }

        return $titles;
    }
}
