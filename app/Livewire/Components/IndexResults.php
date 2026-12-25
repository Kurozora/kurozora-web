<?php

namespace App\Livewire\Components;

use App\Enums\AdaptedAnimeFilter;
use App\Models\Anime;
use App\Models\Character;
use App\Models\Episode;
use App\Models\Game;
use App\Models\LiveAction;
use App\Models\Manga;
use App\Models\Person;
use App\Models\Platform;
use App\Models\Song;
use App\Models\Studio;
use App\Models\User;
use App\Models\UserLibrary;
use App\Support\OrderOptions;
use App\Support\SearchCriteria;
use App\Support\SearchIndex;
use App\Traits\Controller\ConstrainsToLibrary;
use App\Traits\Controller\PaginatesTitles;
use App\Traits\Controller\ResolvesKind;
use App\Traits\Livewire\WithScrollPagination;
use Carbon\Carbon;
use Closure;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Laravel\Scout\Builder as ScoutBuilder;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Livewire;

class IndexResults extends Component
{
    use ConstrainsToLibrary;
    use PaginatesTitles;
    use ResolvesKind;
    use WithScrollPagination;

    /**
     * The class of the model the index lists.
     *
     * @var string $model
     */
    #[Locked]
    public string $model;

    /**
     * The index's validated query string, without the page.
     *
     * @var array $query
     */
    #[Locked]
    public array $query;

    /**
     * The empty state's copy.
     *
     * @var array $emptyState
     */
    #[Locked]
    public array $emptyState;

    /**
     * The titles the index narrows to.
     *
     * @var string $listing
     */
    #[Locked]
    public string $listing;

    /**
     * The values the listing narrows by.
     *
     * @var array $parameters
     */
    #[Locked]
    public array $parameters;

    /**
     * The user whose library, favorites or reminders are listed.
     *
     * @var User|null $owner
     */
    #[Locked]
    public ?User $owner = null;

    /**
     * Prepare the component.
     *
     * @param string    $model
     * @param array     $query
     * @param array     $emptyState
     * @param string    $listing
     * @param array     $parameters
     * @param User|null $owner
     *
     * @return void
     */
    public function mount(string $model, array $query, array $emptyState, string $listing = 'all', array $parameters = [], ?User $owner = null): void
    {
        $this->model = $model;
        $this->query = $query;
        $this->emptyState = $emptyState;
        $this->listing = $listing;
        $this->parameters = $parameters;
        $this->owner = $owner;
    }

    /**
     * The library owner's reading progress for the manga on this page, keyed by manga ID.
     *
     * @return Collection
     */
    #[Computed]
    public function libraryProgress(): Collection
    {
        if ($this->listing !== 'library' || $this->model !== Manga::class) {
            return collect();
        }

        $mangas = collect($this->results->items())->keyBy('id');

        return UserLibrary::where('user_id', '=', $this->owner->id)
            ->where('trackable_type', '=', Manga::class)
            ->whereIn('trackable_id', $mangas->keys())
            ->get(['id', 'trackable_id', 'trackable_type', 'chapters_read', 'volumes_read'])
            ->each(fn (UserLibrary $userLibrary) => $userLibrary->setRelation('trackable', $mangas->get($userLibrary->trackable_id)))
            ->keyBy('trackable_id');
    }

    /**
     * The page of results loaded last.
     *
     * @return Paginator
     */
    #[Computed]
    public function results(): Paginator
    {
        return $this->searchIndex()
            ->simplePaginate()
            ->withPath(Livewire::originalUrl())
            ->appends($this->query);
    }

    /**
     * The criteria the results match.
     *
     * @return SearchCriteria
     */
    protected function criteria(): SearchCriteria
    {
        $filters = isset($this->parameters['kind'])
            ? $this->searchFilters($this->parameters['kind'])
            : $this->model::webSearchFilters();

        if (in_array($this->listing, ['library', 'guest-library'], true)) {
            unset($filters['library_status']);
        }

        return SearchCriteria::fromRequest(
            new Request($this->query),
            filters: $filters,
            orders: $this->listing === 'library' ? OrderOptions::library($this->model) : $this->model::webSearchOrders(),
        );
    }

    /**
     * The library statuses the results are limited to.
     *
     * @return array
     */
    protected function listedStatuses(): array
    {
        return [$this->parameters['status']];
    }

    /**
     * The index of everything the listing matches.
     *
     * @return SearchIndex
     */
    protected function searchIndex(): SearchIndex
    {
        $criteria = $this->criteria();
        $searchIndex = new SearchIndex($this->model, $criteria);

        match ($this->model) {
            Anime::class, Manga::class, Game::class, LiveAction::class => $this->narrowTitles($searchIndex, $criteria),
            Episode::class => $this->narrowEpisodes($searchIndex, $criteria),
            Character::class => $searchIndex
                ->hydrate(fn (Builder $query) => $query->with(['media', 'translation']))
                ->letter('name', 'translations'),
            Person::class => $searchIndex
                ->hydrate(fn (Builder $query) => $query->with(['media']))
                ->letter('first_name'),
            Studio::class => $searchIndex
                ->hydrate(fn (Builder $query) => $query->with(['media']))
                ->letter('name'),
            Song::class => $searchIndex
                ->hydrate(fn (Builder $query) => $query->with(['media'])),
            Platform::class => $searchIndex
                ->hydrate(fn (Builder $query) => $query->with(['media', 'translation']))
                ->letter('original_name'),
        };

        // Guests keep titles under the kind they saved them with.
        if (isset($this->parameters['kind']) && $this->listing !== 'guest-library') {
            $searchIndex->libraryKind($this->parameters['kind']);
        }

        if ($this->owner === null) {
            $searchIndex->matchLibraryStatuses(auth()->user());
        }

        return $searchIndex;
    }

    /**
     * Narrows the titles to the listing and loads what their lockups need.
     *
     * @param SearchIndex    $searchIndex
     * @param SearchCriteria $criteria
     *
     * @return SearchIndex
     */
    protected function narrowTitles(SearchIndex $searchIndex, SearchCriteria $criteria): SearchIndex
    {
        $table = $this->model::TABLE_NAME;

        return match ($this->listing) {
            'library' => $searchIndex
                ->hydrate(fn (Builder $query) => $this->hydrateTitles($query))
                ->library($this->owner, $this->listedStatuses(), excludeHidden: auth()->id() !== $this->owner->id),
            'guest-library' => $searchIndex
                ->from($this->model::whereIn($table . '.slug', $this->parameters['slugs']))
                ->hydrate(fn (Builder $query) => $this->hydrateTitles($query))
                ->index(fn (Builder $query) => $query->orderBy($table . '.id'))
                ->search(fn (ScoutBuilder $query) => $query->whereIn('id', $this->titleIDs($this->model, $this->parameters['slugs']))),
            'favorites' => $this->narrowToOwnerList($searchIndex, fn () => $this->owner->whereFavorited($this->model), 'favorable_id', $criteria),
            'reminders' => $this->narrowToOwnerList($searchIndex, fn () => $this->owner->whereReminded($this->model), 'remindable_id', $criteria),
            'upcoming' => $searchIndex
                ->hydrate(fn (Builder $query) => $this->hydrateTitles($query))
                ->index(fn (Builder $query) => $query->where($table . '.' . $this->parameters['dateColumn'], '>=', yesterday()))
                ->where($this->parameters['dateColumn'], ['>=', yesterday()->timestamp]),
            'continuing' => $searchIndex
                ->hydrate(fn (Builder $query) => $this->hydrateTitles($query))
                ->index(fn (Builder $query) => $query->where([
                    [$table . '.status_id', '=', $this->parameters['statusID']],
                    [$table . '.' . $this->parameters['dateColumn'], '<=', $this->parameters['seasonStartDate']],
                ])
                    ->orderBy($this->parameters['dateColumn'], 'desc'))
                ->where('status_id', $this->parameters['statusID'])
                ->where($this->parameters['dateColumn'], ['<=', Carbon::parse($this->parameters['seasonStartDate'])->timestamp]),
            'adapted' => $this->narrowToAdapted($searchIndex),
            default => $searchIndex
                ->hydrate(fn (Builder $query) => $this->hydrateTitles($query))
                ->index(fn (Builder|Relation $query) => $query->orderByDesc($table . '.view_count')
                    ->orderByDesc($table . '.id')),
        };
    }

    /**
     * Ranks the episodes and loads what their lockups need.
     *
     * @param SearchIndex    $searchIndex
     * @param SearchCriteria $criteria
     *
     * @return SearchIndex
     */
    protected function narrowEpisodes(SearchIndex $searchIndex, SearchCriteria $criteria): SearchIndex
    {
        $table = Episode::TABLE_NAME;

        $searchIndex
            ->hydrate(fn (Builder $query) => $this->hydrateEpisodes($query))
            ->index(fn (Builder $query) => $query->where($table . '.rank_total', '>', 0)
                ->orderBy($table . '.rank_total')
                ->orderBy($table . '.id'));

        // Titles are only indexed by letter in the search engine.
        return $criteria->letter === '' ? $searchIndex : $searchIndex->withoutIndex();
    }

    /**
     * Narrows the titles to the ones on one of the owner's lists.
     *
     * @param SearchIndex    $searchIndex
     * @param Closure        $titles
     * @param string         $keyColumn
     * @param SearchCriteria $criteria
     *
     * @return SearchIndex
     */
    protected function narrowToOwnerList(SearchIndex $searchIndex, Closure $titles, string $keyColumn, SearchCriteria $criteria): SearchIndex
    {
        $constraint = $this->libraryConstraint($this->model, $this->owner, $criteria->libraryStatuses(), $criteria->excludedLibraryStatuses());
        $scoped = fn () => $titles()
            ->withoutIgnoreList()
            ->tap($constraint);

        return $searchIndex
            ->from($scoped())
            ->hydrate(fn (Builder $query) => $this->hydrateTitles($query))
            ->search(fn (ScoutBuilder $query) => $query->whereIn('id', $scoped()->limit(2000)->pluck($keyColumn)->toArray()));
    }

    /**
     * Narrows the titles to the ones adapted to anime.
     *
     * @param SearchIndex $searchIndex
     *
     * @return SearchIndex
     */
    protected function narrowToAdapted(SearchIndex $searchIndex): SearchIndex
    {
        $adaptedIds = $this->model::adaptedToAnime(AdaptedAnimeFilter::fromValue($this->parameters['adaptation']))
            ->pluck($this->model::TABLE_NAME . '.id')
            ->all();

        return $searchIndex
            ->hydrate(fn (Builder $query) => $this->hydrateTitles($query->whereKey($adaptedIds)))
            ->search(fn (ScoutBuilder $query) => $query->whereIn('id', $adaptedIds));
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        return view('livewire.components.index-results', [
            'lockup' => match ($this->model) {
                Episode::class => 'episode',
                Character::class, Person::class => 'person',
                Studio::class => 'studio',
                Song::class => 'music',
                Platform::class => 'platform',
                default => 'small',
            },
        ]);
    }
}
