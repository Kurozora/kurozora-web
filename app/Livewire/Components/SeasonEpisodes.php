<?php

namespace App\Livewire\Components;

use App\Models\Casting;
use App\Models\Character;
use App\Models\Episode;
use App\Models\Season;
use App\Services\EpisodeViewingService;
use App\Support\SearchCriteria;
use App\Support\SearchIndex;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Laravel\Scout\Builder as ScoutBuilder;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Livewire;
use Livewire\WithoutUrlPagination;
use Livewire\WithPagination;

class SeasonEpisodes extends Component
{
    use WithPagination;
    use WithoutUrlPagination;

    /**
     * The season whose episodes are listed.
     *
     * @var Season $season
     */
    #[Locked]
    public Season $season;

    /**
     * The page's validated query string, without the page.
     *
     * @var array $query
     */
    #[Locked]
    public array $query;

    /**
     * The filler kinds the type filter offers.
     *
     * @var array $searchTypes
     */
    #[Locked]
    public array $searchTypes;

    /**
     * The slug of the character the episodes are narrowed to.
     *
     * @var string|null $characterSlug
     */
    #[Locked]
    public ?string $characterSlug = null;

    /**
     * Prepare the component.
     *
     * @param Season      $season
     * @param array       $query
     * @param array       $searchTypes
     * @param string|null $characterSlug
     *
     * @return void
     */
    public function mount(Season $season, array $query, array $searchTypes, ?string $characterSlug = null): void
    {
        $this->season = $season;
        $this->query = $query;
        $this->searchTypes = $searchTypes;
        $this->characterSlug = $characterSlug;
    }

    /**
     * Loads the next page of episodes.
     *
     * @return void
     */
    public function loadMore(): void
    {
        $this->nextPage();
    }

    /**
     * The page of episodes loaded last.
     *
     * @return Paginator
     */
    #[Computed]
    public function episodes(): Paginator
    {
        $seasonID = $this->season->id;
        $criteria = SearchCriteria::fromRequest(
            new Request($this->query),
            filters: Episode::webSearchFilters(),
            orders: Episode::webSearchOrders(),
            searchTypes: $this->searchTypes,
        );

        $searchIndex = (new SearchIndex(Episode::class, $criteria))
            ->hydrate(fn (Builder $query) => $this->hydrateEpisodes($query))
            ->letter('title', 'translations')
            ->type('filler_kind')
            ->index(fn (Builder $query) => $query->where('season_id', '=', $seasonID))
            ->where('season_id', $seasonID);

        if ($this->characterSlug !== null) {
            $characterID = Character::where('slug', '=', $this->characterSlug)->value('id');
            $episodeIDs = $this->season->episodeCast()
                ->whereIn('casting_id', Casting::select('id')->where('character_id', '=', $characterID))
                ->distinct()
                ->pluck('model_id')
                ->all();

            $searchIndex->index(fn (Builder $query) => $query->whereKey($episodeIDs))
                ->search(fn (ScoutBuilder $query) => $query->whereIn('id', $episodeIDs));
        }

        $episodes = $searchIndex->simplePaginate()
            ->withPath(Livewire::originalUrl())
            ->appends($this->query);

        if ($user = auth()->user()) {
            $viewingService = app(EpisodeViewingService::class);
            $firstWatchedNumber = $viewingService->firstWatchedNumber($user, $seasonID);
            $firstUnwatchedNumber = $viewingService->firstUnwatchedNumber($user, $seasonID);

            foreach ($episodes as $episode) {
                $episode->setAttribute('firstWatchedNumber', $firstWatchedNumber)
                    ->setAttribute('firstUnwatchedNumber', $firstUnwatchedNumber);
            }
        }

        return $episodes;
    }

    /**
     * Loads what the episode lockups need.
     *
     * @param Builder $query
     *
     * @return Builder
     */
    protected function hydrateEpisodes(Builder $query): Builder
    {
        return $query->withoutGlobalScopes()
            ->with([
                'anime' => function ($query) {
                    $query->withoutGlobalScopes()
                        ->with(['media', 'translation']);
                },
                'media',
                'season' => function ($query) {
                    $query->withoutGlobalScopes()
                        ->with(['translation']);
                },
                'translation',
            ])
            ->when(auth()->user(), function ($query, $user) {
                return $query->withCount([
                    'userWatchedEpisodes as viewingsCount' => function ($query) use ($user) {
                        $query->where('user_id', $user->id)
                            ->completed();
                    },
                ]);
            });
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        return view('livewire.components.season-episodes');
    }
}
