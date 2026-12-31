<?php

namespace App\Livewire\Components;

use App\Enums\ChartKind;
use App\Models\Anime;
use App\Models\Character;
use App\Models\Episode;
use App\Models\Game;
use App\Models\LiveAction;
use App\Models\Manga;
use App\Models\Person;
use App\Models\Song;
use App\Models\Studio;
use App\Traits\Controller\PaginatesTitles;
use App\Traits\Livewire\WithScrollPagination;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Livewire;

class ChartList extends Component
{
    use PaginatesTitles;
    use WithScrollPagination;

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
            ChartKind::LiveAction => $this->hydrateTitles(LiveAction::query()),
            ChartKind::Manga, ChartKind::Novels => $this->hydrateTitles(Manga::query()),
            ChartKind::People => Person::with(['media']),
            ChartKind::Songs => Song::with(['media']),
            ChartKind::Studios => Studio::with(['media']),
        };

        return ChartKind::constrain($query, $this->chartKind)
            ->where('rank_total', '!=', 0)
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
