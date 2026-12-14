<?php

namespace App\Livewire\Components;

use App\Models\User;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\Livewire;
use Livewire\WithoutUrlPagination;
use Livewire\WithPagination;

class ReputationLeaderboard extends Component
{
    use WithPagination;
    use WithoutUrlPagination;

    /**
     * The number of users loaded at a time.
     *
     * @var int
     */
    const int PER_PAGE = 100;

    /**
     * Loads the next page of users.
     *
     * @return void
     */
    public function loadMore(): void
    {
        $this->nextPage();
    }

    /**
     * The page of users loaded last.
     *
     * @return Paginator
     */
    #[Computed]
    public function users(): Paginator
    {
        return User::with(['media'])
            ->withCount(['followers'])
            ->when(auth()->user(), function ($query, $user) {
                $query->withExists(['followers as isFollowed' => function ($query) use ($user) {
                    $query->where('user_id', '=', $user->id);
                }]);
            })
            ->orderByDesc('reputation_count')
            ->orderBy('id')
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
        return view('livewire.components.reputation-leaderboard');
    }
}
