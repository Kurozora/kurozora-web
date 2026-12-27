<?php

namespace App\Livewire\Components;

use App\Models\Achievement;
use App\Models\User;
use App\Models\UserAchievement;
use App\Models\UserBlock;
use App\Models\UserFollow;
use App\Traits\Livewire\WithScrollPagination;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Relations\Relation;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Livewire;

class UserList extends Component
{
    use WithScrollPagination;

    /**
     * The number of entries loaded at a time.
     *
     * @var int
     */
    const int PER_PAGE = 25;

    /**
     * The user whose list is shown.
     *
     * @var User $user
     */
    #[Locked]
    public User $user;

    /**
     * The list being shown.
     *
     * @var string $list
     */
    #[Locked]
    public string $list;

    /**
     * Prepare the component.
     *
     * @param User   $user
     * @param string $list
     *
     * @return void
     */
    public function mount(User $user, string $list): void
    {
        $this->user = $user;
        $this->list = $list;
    }

    /**
     * The page of entries loaded last.
     *
     * @return Paginator
     */
    #[Computed]
    public function entries(): Paginator
    {
        $query = match ($this->list) {
            'followers' => $this->follows($this->user->followers()),
            'following' => $this->follows($this->user->following()),
            'achievements' => Achievement::achievedByUser($this->user)
                ->with('media')
                ->orderBy('is_achieved', 'desc')
                ->orderBy(UserAchievement::TABLE_NAME . '.created_at')
                ->orderBy(Achievement::TABLE_NAME . '.name'),
            'blocked' => $this->blockedUsers(),
            'muted' => $this->mutedUsers(),
        };

        return $query->simplePaginate(self::PER_PAGE)
            ->withPath(Livewire::originalUrl());
    }

    /**
     * The given follows with what their lockups need.
     *
     * @param Relation $follows
     *
     * @return Relation
     */
    protected function follows(Relation $follows): Relation
    {
        return $follows->with(['media'])
            ->withCount(['followers'])
            ->when(auth()->user(), function ($query, $authUser) {
                $query->withExists(['followers as isFollowed' => function ($query) use ($authUser) {
                    $query->where('user_id', '=', $authUser->id);
                }]);
            })
            ->orderBy(UserFollow::TABLE_NAME . '.created_at', 'desc');
    }

    /**
     * The accounts the user blocked.
     *
     * @return Relation
     */
    protected function blockedUsers(): Relation
    {
        abort_unless(auth()->id() === $this->user->id, 403);

        return $this->user->blockedModels()
            ->with(['media'])
            ->withCount(['followers'])
            ->orderBy(UserBlock::TABLE_NAME . '.created_at', 'desc');
    }

    /**
     * The accounts the user muted.
     *
     * @return Relation
     */
    protected function mutedUsers(): Relation
    {
        abort_unless(auth()->id() === $this->user->id, 403);

        return $this->user->mutedUsers()
            ->with(['media'])
            ->withCount(['followers'])
            ->orderByPivot('id', 'desc');
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        return view('livewire.components.user-list');
    }
}
