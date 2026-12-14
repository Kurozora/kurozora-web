<?php

namespace App\Livewire\Components;

use App\Support\SearchCriteria;
use App\Support\SearchIndex;
use App\Traits\Controller\PaginatesTitles;
use App\Traits\Controller\ResolvesKind;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Livewire;
use Livewire\WithoutUrlPagination;
use Livewire\WithPagination;

class CatalogResults extends Component
{
    use PaginatesTitles;
    use ResolvesKind;
    use WithPagination;
    use WithoutUrlPagination;

    /**
     * The kind of title the catalog lists.
     *
     * @var int $kind
     */
    #[Locked]
    public int $kind;

    /**
     * The catalog's validated query string, without the page.
     *
     * @var array $query
     */
    #[Locked]
    public array $query;

    /**
     * The media types the type filter offers.
     *
     * @var array $searchTypes
     */
    #[Locked]
    public array $searchTypes;

    /**
     * The empty state's copy.
     *
     * @var array $emptyState
     */
    #[Locked]
    public array $emptyState;

    /**
     * Prepare the component.
     *
     * @param int   $kind
     * @param array $query
     * @param array $searchTypes
     * @param array $emptyState
     *
     * @return void
     */
    public function mount(int $kind, array $query, array $searchTypes, array $emptyState): void
    {
        $this->kind = $kind;
        $this->query = $query;
        $this->searchTypes = $searchTypes;
        $this->emptyState = $emptyState;
    }

    /**
     * Loads the next page of titles.
     *
     * @return void
     */
    public function loadMore(): void
    {
        $this->nextPage();
    }

    /**
     * The page of titles loaded last.
     *
     * @return Paginator
     */
    #[Computed]
    public function results(): Paginator
    {
        $modelClass = $this->modelClass($this->kind);
        $criteria = SearchCriteria::fromRequest(
            new Request($this->query),
            filters: $modelClass::webSearchFilters(),
            orders: $modelClass::webSearchOrders(),
            searchTypes: $this->searchTypes,
        );

        $searchIndex = (new SearchIndex($modelClass, $criteria))
            ->hydrate(fn (Builder $query) => $this->hydrateTitles($query))
            ->index(fn (Builder|Relation $query) => $query->orderByDesc($modelClass::TABLE_NAME . '.view_count')
                ->orderByDesc($modelClass::TABLE_NAME . '.id'));

        $user = auth()->user();

        if ($user !== null && !empty($criteria->libraryStatuses())) {
            $searchIndex->library($user, $criteria->libraryStatuses());
        }

        return $searchIndex->simplePaginate()
            ->withPath(Livewire::originalUrl())
            ->appends($this->query);
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        return view('livewire.components.catalog-results');
    }
}
