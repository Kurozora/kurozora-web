<?php

namespace App\Livewire\Components;

use App\Enums\SearchScope;
use App\Enums\UserLibraryKind;
use App\Http\Controllers\Web\SearchSuggestionsController;
use App\Models\Anime;
use App\Models\Character;
use App\Models\Episode;
use App\Models\Game;
use App\Models\LiveAction;
use App\Models\Manga;
use App\Models\Person;
use App\Models\Post;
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
use Laravel\Scout\Builder as ScoutBuilder;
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
     * The values the search narrows by.
     *
     * @var array $parameters
     */
    #[Locked]
    public array $parameters;

    /**
     * The library kind the searched titles belong to.
     *
     * @var int|null $libraryKind
     */
    #[Locked]
    public ?int $libraryKind = null;

    /**
     * Prepare the component.
     *
     * @param string   $model
     * @param array    $query
     * @param array    $searchTypes
     * @param string   $scope
     * @param array    $parameters
     * @param int|null $libraryKind
     *
     * @return void
     */
    public function mount(string $model, array $query, array $searchTypes, string $scope, array $parameters = [], ?int $libraryKind = null): void
    {
        $this->libraryKind = $libraryKind;
        $this->parameters = $parameters;
        $this->model = $model;
        $this->query = $query;
        $this->searchTypes = $searchTypes;
        $this->scope = $scope;
    }

    /**
     * The entities offered when nothing is found.
     *
     * @return array
     */
    #[Computed]
    public function suggestedEntities(): array
    {
        return SearchSuggestionsController::suggestedEntities();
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
            Manga::class => [
                'url' => route('contributions.create.manga'),
                'label' => $this->libraryKind === UserLibraryKind::Novel ? __('Suggest a New Novel') : __('Suggest a New Manga'),
            ],
            Game::class => ['url' => route('contributions.create.games'), 'label' => __('Suggest a New Game')],
            LiveAction::class => ['url' => route('contributions.create.live-action'), 'label' => __('Suggest a New Live Action')],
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
            filters: $this->model === Manga::class
                ? Manga::webSearchFilters($this->libraryKind)
                : $this->model::webSearchFilters(),
            orders: $this->model::webSearchOrders(),
            searchTypes: $this->searchTypes,
            defaultType: 'anime',
        );
        $user = auth()->user();

        if ($criteria->search === '') {
            return new SimplePaginator([], $criteria->perPage);
        }

        $searchesGuestLibrary = $this->scope === SearchScope::Library && $user === null;

        if ($searchesGuestLibrary && empty($this->parameters['slugs'])) {
            return new SimplePaginator([], $criteria->perPage);
        }

        try {
            $searchIndex = (new SearchIndex($this->model, $criteria))
                ->withoutIndex()
                ->hydrate($this->hydration());

            if ($this->libraryKind !== null) {
                $searchIndex->libraryKind($this->libraryKind);
            }

            if ($user !== null && $this->scope === SearchScope::Library) {
                $searchIndex->library($user);
            }

            $searchIndex->matchLibraryStatuses($user);

            if ($searchesGuestLibrary) {
                $searchIndex->search(fn (ScoutBuilder $query) => $query->whereIn('id', $this->titleIDs($this->model, $this->parameters['slugs'])));
            }

            $results = $searchIndex->simplePaginate()
                ->withPath(Livewire::originalUrl())
                ->appends($this->query + array_filter(['scope' => $this->scope === SearchScope::Library ? $this->scope : null]));

            if ($this->scope !== SearchScope::Library && $results->currentPage() === 1 && $results->isNotEmpty()) {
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
            Anime::class, Game::class, Manga::class, LiveAction::class => fn (Builder $query) => $this->hydrateTitles($query),
            Character::class, Song::class => fn (Builder $query) => $query->with(['media', 'translation']),
            Episode::class => fn (Builder $query) => $this->hydrateEpisodes($query),
            Post::class => fn (Builder $query) => $query->visibleTo(auth()->user())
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
                Post::class => 'message',
                Song::class => 'music',
                Studio::class => 'studio',
                User::class => 'user',
                default => 'small',
            },
        ]);
    }
}
