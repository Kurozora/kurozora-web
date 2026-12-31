<?php

namespace App\Http\Controllers\Web;

use App\Enums\SearchType;
use App\Http\Controllers\Controller;
use App\Models\Anime;
use App\Models\Character;
use App\Models\Episode;
use App\Models\Game;
use App\Models\LiveAction;
use App\Models\Manga;
use App\Models\Person;
use App\Models\SearchQuery;
use App\Models\Song;
use App\Models\Studio;
use App\Models\User;
use App\Support\DiscoverFeed;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Meilisearch\Client as MeilisearchClient;
use Meilisearch\Contracts\SearchQuery as MeilisearchQuery;

class SearchSuggestionsController extends Controller
{
    /**
     * The search query.
     *
     * @var string $searchQuery
     */
    protected string $searchQuery = '';

    /**
     * The suggested search types.
     *
     * @var string[] $suggestedTypes
     */
    protected array $suggestedTypes = [
        SearchType::Shows,
        SearchType::Literatures,
        SearchType::Novels,
        SearchType::Games,
        SearchType::LiveAction,
        SearchType::Episodes,
        SearchType::Characters,
        SearchType::People,
        SearchType::Songs,
        SearchType::Studios,
        SearchType::Users,
    ];

    /**
     * Show the search suggestions for a query.
     *
     * @param Request $request
     *
     * @return Application|Factory|View
     */
    public function index(Request $request): Application|Factory|View
    {
        $this->searchQuery = trim($request->string('q'));

        return $this->render();
    }

    /**
     * Render the suggestions.
     *
     * @return Application|Factory|View
     */
    protected function render(): Application|Factory|View
    {
        if ($this->searchQuery === '') {
            return view('search.partials.discover', [
                'entities' => static::suggestedEntities(),
            ]);
        }

        $searchResults = [];
        $searchTypes = SearchType::asWebSelectArray();
        $hits = $this->searchHits();
        $phraseSuggestions = SearchQuery::completions($hits[SearchQuery::class], $this->searchQuery, static::PHRASE_SUGGESTION_COUNT);

        foreach ($this->suggestedTypes as $suggestedType) {
            $searchableModel = SearchType::modelClass($suggestedType);
            $results = $this->loadResults($searchableModel, array_column($hits[$suggestedType], 'id'));

            if ($results->isNotEmpty()) {
                $title = $searchTypes[$suggestedType];
                $searchResults[] = [
                    'title' => $title,
                    'type' => $searchableModel::TABLE_NAME,
                    'search_type' => str($title)->slug()->value(),
                    'results' => $results,
                ];
            }
        }

        return view('search.suggestions', [
            'searchQuery' => $this->searchQuery,
            'searchResults' => $searchResults,
            'phraseSuggestions' => $phraseSuggestions,
        ]);
    }

    /**
     * The number of query phrases suggested while typing.
     */
    private const int PHRASE_SUGGESTION_COUNT = 5;

    /**
     * The number of results shown for each kind.
     */
    private const int RESULT_COUNT = 5;

    /**
     * Searches every type and the popular phrases in one request.
     *
     * @return array<string, array>
     */
    protected function searchHits(): array
    {
        $queries = array_map(
            fn (string $suggestedType) => (new MeilisearchQuery())
                ->setIndexUid((new (SearchType::modelClass($suggestedType)))->searchableAs())
                ->setQuery($this->searchQuery)
                ->setFilter($this->typeFilter($suggestedType))
                ->setAttributesToRetrieve(['id'])
                ->setLimit(static::RESULT_COUNT),
            $this->suggestedTypes
        );
        $queries[] = (new MeilisearchQuery())
            ->setIndexUid((new SearchQuery)->searchableAs())
            ->setQuery($this->searchQuery)
            ->setAttributesToRetrieve(['query', 'hits'])
            ->setLimit(static::PHRASE_SUGGESTION_COUNT * SearchQuery::OVERSAMPLING);

        $results = app(MeilisearchClient::class)->multiSearch($queries)['results'];

        return array_combine([...$this->suggestedTypes, SearchQuery::class], array_column($results, 'hits'));
    }

    /**
     * The search index filter that keeps the entries of the given type.
     *
     * @param string $suggestedType
     *
     * @return string[]
     */
    protected function typeFilter(string $suggestedType): array
    {
        return SearchType::modelClass($suggestedType) === Manga::class
            ? [Manga::indexFilter(SearchType::libraryKind($suggestedType))]
            : [];
    }

    /**
     * Loads the found models in the order of their ids.
     *
     * @param class-string $searchableModel
     * @param int[]        $ids
     *
     * @return Collection
     */
    protected function loadResults(string $searchableModel, array $ids): Collection
    {
        if (empty($ids)) {
            return new Collection();
        }

        $order = array_flip($ids);
        $query = $searchableModel::whereIn('id', $ids);

        switch ($searchableModel) {
            case Anime::class:
            case Game::class:
            case LiveAction::class:
            case Manga::class:
                $query->with(['genres', 'media', 'mediaStat', 'themes', 'translation'])
                    ->when(auth()->user(), function ($query, $user) {
                        $query->with(['library' => function ($query) use ($user) {
                            $query->where('user_id', '=', $user->id);
                        }]);
                    });
                break;
            case Character::class:
                $query->with(['media', 'translation']);
                break;
            case Episode::class:
                $query->with([
                    'anime' => function ($query) {
                        $query->with(['media', 'translation']);
                    },
                    'media',
                    'season' => function ($query) {
                        $query->with(['translation']);
                    },
                    'translation',
                ])
                    ->when(auth()->user(), function ($query, $user) {
                        $query->withCount([
                            'userWatchedEpisodes as viewingsCount' => function ($query) use ($user) {
                                $query->where('user_id', $user->id)
                                    ->completed();
                            },
                        ]);
                    });
                break;
            case Person::class:
            case Studio::class:
                $query->with(['media']);
                break;
            case Song::class:
                $query->with(['media', 'translations']);
                break;
            case User::class:
                $query->with(['media'])
                    ->withCount(['followers'])
                    ->when(auth()->user(), function ($query, $user) {
                        $query->withExists(['followers as isFollowed' => function ($query) use ($user) {
                            $query->where('user_id', '=', $user->id);
                        }]);
                    });
                break;
        }

        return $query->get()
            ->sortBy(fn ($model) => $order[$model->getKey()])
            ->values();
    }

    /**
     * The number of entries Discover shows.
     */
    private const int DISCOVER_COUNT = 15;

    /**
     * The entities offered before a query is entered.
     *
     * @return array
     */
    public static function suggestedEntities(): array
    {
        $searchableModel = DiscoverFeed::model();
        $ids = array_slice(DiscoverFeed::ids($searchableModel, auth()->user()), 0, static::DISCOVER_COUNT);
        $order = array_flip($ids);

        return $searchableModel::whereIn('id', $ids)
            ->with(['genres', 'media', 'mediaStat', 'themes', 'translation'])
            ->when(auth()->user(), function ($query, $user) {
                $query->with(['library' => function ($query) use ($user) {
                    $query->where('user_id', '=', $user->id);
                }]);
            })
            ->get()
            ->sortBy(fn ($model) => $order[$model->getKey()])
            ->values()
            ->all();
    }
}
