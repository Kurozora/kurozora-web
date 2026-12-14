<?php

namespace App\Livewire\Components;

use App\Models\FeedMessage;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Livewire;
use Livewire\WithoutUrlPagination;
use Livewire\WithPagination;

class FeedActivity extends Component
{
    use WithPagination;
    use WithoutUrlPagination;

    /**
     * The number of quotes or re-shares loaded at a time.
     *
     * @var int
     */
    const int PER_PAGE = 25;

    /**
     * The message whose activity is listed.
     *
     * @var FeedMessage $feedMessage
     */
    #[Locked]
    public FeedMessage $feedMessage;

    /**
     * The tab being shown.
     *
     * @var string $tab
     */
    #[Locked]
    public string $tab;

    /**
     * The order of the activity.
     *
     * @var string $sort
     */
    #[Locked]
    public string $sort;

    /**
     * Prepare the component.
     *
     * @param FeedMessage $feedMessage
     * @param string      $tab
     * @param string      $sort
     *
     * @return void
     */
    public function mount(FeedMessage $feedMessage, string $tab, string $sort): void
    {
        $this->feedMessage = $feedMessage;
        $this->tab = $tab;
        $this->sort = $sort;
    }

    /**
     * Loads the next page of activity.
     *
     * @return void
     */
    public function loadMore(): void
    {
        $this->nextPage();
    }

    /**
     * The page of quotes or re-shares loaded last.
     *
     * @return Paginator
     */
    #[Computed]
    public function activity(): Paginator
    {
        $authUser = auth()->user();

        if ($this->tab === 'reshares') {
            $query = $this->feedMessage->simpleReShares()
                ->with([
                    'user' => function (BelongsTo $belongsTo) use ($authUser) {
                        $belongsTo->with(['media'])
                            ->withCount(['followers'])
                            ->when($authUser, function ($query, $user) {
                                $query->withExists(['followers as isFollowed' => function ($query) use ($user) {
                                    $query->where('user_id', '=', $user->id);
                                }]);
                            });
                    },
                ]);
        } else {
            $query = $this->feedMessage->quoteReShares()
                ->with(FeedMessage::lockupEagerLoads($authUser))
                ->withCount(['replies', 'reShares'])
                ->when($authUser, function ($query, $user) {
                    $query->withExists(['simpleReShares as isReShared' => function ($query) use ($user) {
                        $query->where('user_id', '=', $user->id);
                    }]);
                });
        }

        match ($this->sort) {
            'top' => $query->orderByDesc('ranking_score')->orderByDesc('created_at'),
            default => $query->orderByDesc('created_at'),
        };

        return $query->simplePaginate(self::PER_PAGE)
            ->withPath(Livewire::originalUrl())
            ->appends(array_filter([
                'tab' => $this->tab === 'quotes' ? null : $this->tab,
                'sort' => $this->sort === 'recent' ? null : $this->sort,
            ]));
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        return view('livewire.components.feed-activity');
    }
}
