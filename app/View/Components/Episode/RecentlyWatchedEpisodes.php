<?php

namespace App\View\Components\Episode;

use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\View\Component;

class RecentlyWatchedEpisodes extends Component
{
    /**
     * The episodes the user watched most recently.
     *
     * @var Collection $episodes
     */
    public Collection $episodes;

    /**
     * The URL that re-renders the section.
     *
     * @var string $refreshUrl
     */
    public string $refreshUrl;

    /**
     * Create a new component instance.
     */
    public function __construct()
    {
        $user = auth()->user();

        $this->episodes = $user->watched_episodes()
            ->withCount([
                'userWatchedEpisodes as viewingsCount' => function ($query) use ($user) {
                    $query->where('user_id', $user->id)
                        ->completed();
                },
            ])
            ->limit(12)
            ->get();
        $this->refreshUrl = route('up-next.section', ['recently-watched'], false);
    }

    /**
     * Get the view that represents the component.
     *
     * @return View
     */
    public function render(): View
    {
        return view('components.episode.recently-watched-episodes');
    }
}
