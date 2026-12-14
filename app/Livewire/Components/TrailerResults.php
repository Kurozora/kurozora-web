<?php

namespace App\Livewire\Components;

use App\Support\SearchCriteria;
use App\Support\SearchIndex;
use App\Traits\Controller\QueriesTrailers;
use App\Traits\Controller\ResolvesKind;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Livewire;
use Livewire\WithoutUrlPagination;
use Livewire\WithPagination;

class TrailerResults extends Component
{
    use QueriesTrailers;
    use ResolvesKind;
    use WithPagination;
    use WithoutUrlPagination;

    /**
     * The library kind whose trailers are listed.
     *
     * @var int $kind
     */
    #[Locked]
    public int $kind;

    /**
     * The page's validated query string, without the page.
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
     * The order the trailers are listed in.
     *
     * @var int $sort
     */
    #[Locked]
    public int $sort;

    /**
     * The empty state shown when no trailer matches.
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
     * @param int   $sort
     * @param array $emptyState
     *
     * @return void
     */
    public function mount(int $kind, array $query, array $searchTypes, int $sort, array $emptyState): void
    {
        $this->kind = $kind;
        $this->query = $query;
        $this->searchTypes = $searchTypes;
        $this->sort = $sort;
        $this->emptyState = $emptyState;
    }

    /**
     * Loads the next page of trailers.
     *
     * @return void
     */
    public function loadMore(): void
    {
        $this->nextPage();
    }

    /**
     * The page of trailers loaded last.
     *
     * @return Paginator
     */
    #[Computed]
    public function videos(): Paginator
    {
        $modelClass = $this->modelClass($this->kind);
        $criteria = SearchCriteria::fromRequest(
            new Request($this->query),
            filters: $modelClass::webSearchFilters(),
            orders: $modelClass::webSearchOrders(),
            searchTypes: $this->searchTypes,
        );

        $parentIds = $criteria->isSearching()
            ? (new SearchIndex($modelClass, $criteria))->keys()
            : null;

        return $this->applyTrailerSort($this->videoQuery($this->kind, $this->sort, $parentIds), $this->sort)
            ->simplePaginate($criteria->perPage)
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
        return view('livewire.components.trailer-results');
    }
}
