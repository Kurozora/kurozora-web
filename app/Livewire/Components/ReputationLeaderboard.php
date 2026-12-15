<?php

namespace App\Livewire\Components;

use App\Models\User;
use App\Traits\Livewire\WithScrollPagination;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\Livewire;

class ReputationLeaderboard extends Component
{
    use WithScrollPagination;

    /**
     * The number of users loaded at a time.
     *
     * @var int
     */
    const int PER_PAGE = 100;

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
            ->rankedByReputation()
            ->simplePaginate(self::PER_PAGE)
            ->withPath(Livewire::originalUrl());
    }

    /**
     * The signed-in user, ready for their pinned row.
     *
     * @return User|null
     */
    #[Computed]
    public function ownUser(): ?User
    {
        $user = auth()->user();

        if ($user === null) {
            return null;
        }

        return User::with(['media'])
            ->withCount(['followers'])
            ->find($user->id);
    }

    /**
     * The signed-in user's place on the leaderboard.
     *
     * @return int|null
     */
    #[Computed]
    public function ownRank(): ?int
    {
        return $this->ownUser?->reputationRank();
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
