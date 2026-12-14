<?php

namespace App\Livewire\Components;

use App\Enums\ChartKind;
use App\Models\Anime;
use App\Models\Character;
use App\Models\Episode;
use App\Models\Game;
use App\Models\Manga;
use App\Models\Person;
use App\Models\Song;
use App\Models\Studio;
use App\Traits\Controller\PaginatesTitles;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Livewire;
use Livewire\WithoutUrlPagination;
use Livewire\WithPagination;

class ChartList extends Component
{
    use PaginatesTitles;
    use WithPagination;
    use WithoutUrlPagination;

    /**
     * The number of entries loaded at a time.
     *
     * @var int
     */
    const int PER_PAGE = 25;

    /**
     * The kind of chart shown.
     *
     * @var string $chartKind
     */
    #[Locked]
    public string $chartKind;

    /**
     * Prepare the component.
     *
     * @param string $chartKind
     *
     * @return void
     */
    public function mount(string $chartKind): void
    {
        $this->chartKind = $chartKind;
    }

    /**
     * Loads the next page of the chart.
     *
     * @return void
     */
    public function loadMore(): void
    {
        $this->nextPage();
    }

    /**
     * The page of the chart loaded last.
     *
     * @return Paginator
     */
    #[Computed]
    public function chart(): Paginator
    {
        $query = match ($this->chartKind) {
            ChartKind::Anime => $this->hydrateTitles(Anime::query()),
            ChartKind::Characters => Character::with(['media', 'translation']),
            ChartKind::Episodes => Episode::with([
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
            ChartKind::Games => $this->hydrateTitles(Game::query()),
            ChartKind::Manga => $this->hydrateTitles(Manga::query()),
            ChartKind::People => Person::with(['media']),
            ChartKind::Songs => Song::with(['media']),
            ChartKind::Studios => Studio::with(['media']),
        };

        return $query->where('rank_total', '!=', 0)
            ->orderBy('rank_total')
            ->simplePaginate(self::PER_PAGE)
            ->withPath(Livewire::originalUrl());
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        return view('livewire.components.chart-list', [
            'lockup' => match ($this->chartKind) {
                ChartKind::Characters, ChartKind::People => 'person',
                ChartKind::Episodes => 'episode',
                ChartKind::Songs => 'music',
                ChartKind::Studios => 'studio',
                default => 'small',
            },
        ]);
    }
}
