<?php

namespace App\Livewire\Components;

use App\Models\Episode;
use App\Models\Season;
use App\Models\User;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Blade;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Renderless;
use Livewire\Component;
use Livewire\Livewire;
use Livewire\WithoutUrlPagination;
use Livewire\WithPagination;

class UpNextList extends Component
{
    use WithPagination;
    use WithoutUrlPagination;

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
     * The row of the episode to watch next in the given episode's anime.
     *
     * @param int $id
     *
     * @return string
     */
    #[Renderless]
    public function nextEpisodeRow(int $id): string
    {
        $animeID = Season::withoutGlobalScopes()
            ->whereKey(Episode::withoutGlobalScopes()->whereKey($id)->select('season_id'))
            ->value('anime_id');

        $episode = $animeID === null ? null : $this->query($this->user(), $animeID)->first();

        if ($episode === null) {
            return '';
        }

        return Blade::render('<x-lockups.episode-lockup :episode="$episode" :is-row="false" />', [
            'episode' => $episode,
        ]);
    }

    /**
     * The page of episodes loaded last.
     *
     * @return Paginator
     */
    #[Computed]
    public function episodes(): Paginator
    {
        return $this->query($this->user())
            ->simplePaginate(25)
            ->withPath(Livewire::originalUrl());
    }

    /**
     * The episodes the user watches next.
     *
     * @param User     $user
     * @param int|null $animeID
     *
     * @return Builder
     */
    protected function query(User $user, ?int $animeID = null): Builder
    {
        return $user->up_next_episodes($animeID === null ? null : (string) $animeID)
            ->withCount([
                'userWatchedEpisodes as viewingsCount' => function ($query) use ($user) {
                    $query->where('user_id', $user->id)
                        ->completed();
                },
            ])
            ->orderBy(Episode::TABLE_NAME . '.id');
    }

    /**
     * The signed-in user.
     *
     * @return User
     */
    protected function user(): User
    {
        $user = auth()->user();

        abort_if($user === null, 401);

        return $user;
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        return view('livewire.components.up-next-list');
    }
}
