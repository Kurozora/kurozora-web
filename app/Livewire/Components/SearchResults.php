<?php

namespace App\Livewire\Components;

use App\Enums\SearchScope;
use App\Models\Anime;
use App\Models\Character;
use App\Models\Episode;
use App\Models\FeedMessage;
use App\Models\Game;
use App\Models\Manga;
use App\Models\Person;
use App\Models\SearchQuery;
use App\Models\Song;
use App\Models\Studio;
use App\Models\User;
use App\Support\SearchCriteria;
use App\Support\SearchIndex;
use App\Support\SearchPaginator;
use App\Traits\Controller\PaginatesTitles;
use App\Traits\Livewire\WithScrollPagination;
use Closure;
use Exception;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator as SimplePaginator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Livewire;

class SearchResults extends Component
{
    use PaginatesTitles;
    use WithScrollPagination;

    /**
     * The class of the model being searched.
     *
     * @var string $model
     */
    #[Locked]
    public string $model;

    /**
     * The search's validated query string, without the page.
     *
     * @var array $query
     */
    #[Locked]
    public array $query;

    /**
     * The types the type filter offers.
     *
     * @var array $searchTypes
     */
    #[Locked]
    public array $searchTypes;

    /**
     * Whether the search covers the catalog or the user's library.
     *
     * @var string $scope
     */
    #[Locked]
    public string $scope;

    /**
     * The searches suggested when nothing is found.
     *
     * @var array $suggestions
     */
    #[Locked]
    public array $suggestions;

    /**
     * Prepare the component.
     *
     * @param string $model
     * @param array  $query
     * @param array  $searchTypes
     * @param string $scope
     * @param array  $suggestions
     *
     * @return void
     */
    public function mount(string $model, array $query, array $searchTypes, string $scope, array $suggestions): void
    {
        $this->model = $model;
        $this->query = $query;
        $this->searchTypes = $searchTypes;
        $this->scope = $scope;
        $this->suggestions = $suggestions;
    }

    /**
     * The page and wording that suggest the missing entry.
     *
     * @return array|null
     */
    #[Computed]
    public function newEntry(): ?array
    {
        if (blank($this->query['q'] ?? null) || !(auth()->user()?->can('contribute') ?? false)) {
            return null;
        }

        $newEntry = match ($this->model) {
            Anime::class => ['url' => route('contributions.create.anime'), 'label' => __('Suggest a New Anime')],
            Manga::class => ['url' => route('contributions.create.manga'), 'label' => __('Suggest a New Manga')],
            Game::class => ['url' => route('contributions.create.games'), 'label' => __('Suggest a New Game')],
            Person::class => ['url' => route('contributions.create.people'), 'label' => __('Suggest a New Person')],
            Character::class => ['url' => route('contributions.create.characters'), 'label' => __('Suggest a New Character')],
            default => null,
        };

        return $newEntry === null ? null : ['url' => $newEntry['url'] . '?' . http_build_query(['name' => trim((string) $this->query['q'])])] + $newEntry;
    }

    /**
     * The page of results loaded last.
     *
     * @return Paginator
     */
    #[Computed]
    public function results(): Paginator
    {
        $criteria = SearchCriteria::fromRequest(
            new Request($this->query),
            filters: $this->model::webSearchFilters(),
            orders: $this->model::webSearchOrders(),
            searchTypes: $this->searchTypes,
            defaultType: 'anime',
        );
        [$wheres, $whereIns] = $criteria->wheres();
        $user = auth()->user();

        if ($criteria->search === '' && empty($wheres) && empty($whereIns) && $criteria->letter === '') {
            return new SimplePaginator([], $criteria->perPage);
        }

        if ($this->scope === SearchScope::Library && $user === null) {
            return new SimplePaginator([], $criteria->perPage);
        }

        $libraryStatuses = $criteria->libraryStatuses();
        $searchesLibrary = $user !== null && ($this->scope === SearchScope::Library || !empty($libraryStatuses));

        try {
            $searchIndex = (new SearchIndex($this->model, $criteria))
                ->withoutIndex()
                ->type(null)
                ->hydrate($this->hydration());

            if ($searchesLibrary) {
                $searchIndex->library($user, $libraryStatuses);
            }

            $results = $searchIndex->simplePaginate()
                ->withPath(Livewire::originalUrl())
                ->appends($this->query + array_filter(['scope' => $this->scope === SearchScope::Library ? $this->scope : null]));

            if ($this->scope !== SearchScope::Library && $criteria->search !== '' && $results->currentPage() === 1 && $results->isNotEmpty()) {
                SearchQuery::log($criteria->search);
            }

            return $results;
        } catch (Exception) {
            return new SimplePaginator([], $criteria->perPage);
        }
    }

    /**
     * Whether more results match than the search engine pages through.
     *
     * @return bool
     */
    #[Computed]
    public function hasUncountedResults(): bool
    {
        return $this->results instanceof SearchPaginator && $this->results->hasUncountedResults;
    }

    /**
     * The eager loads the lockups of the searched model need.
     *
     * @return Closure
     */
    protected function hydration(): Closure
    {
        return match ($this->model) {
            Anime::class, Game::class, Manga::class => fn (Builder $query) => $this->hydrateTitles($query),
            Character::class, Song::class => fn (Builder $query) => $query->with(['media', 'translation']),
            Episode::class => fn (Builder $query) => $query->with([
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
                }),
            FeedMessage::class => fn (Builder $query) => $query->visibleTo(auth()->user())
                ->forLockup(auth()->user()),
            User::class => fn (Builder $query) => $query->with(['media'])
                ->withCount(['followers'])
                ->when(auth()->user(), function ($query, $user) {
                    $query->withExists(['followers as isFollowed' => function ($query) use ($user) {
                        $query->where('user_id', '=', $user->id);
                    }]);
                }),
            default => fn (Builder $query) => $query->with(['media']),
        };
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        return view('livewire.components.search-results', [
            'lockup' => match ($this->model) {
                Episode::class => 'episode',
                Character::class, Person::class => 'person',
                FeedMessage::class => 'message',
                Song::class => 'music',
                Studio::class => 'studio',
                User::class => 'user',
                default => 'small',
            },
        ]);
    }
}
