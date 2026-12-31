<?php

namespace App\View\Components;

use App\Models\Anime;
use App\Models\Game;
use App\Models\LiveAction;
use App\Models\Manga;
use App\Support\TitlePolls;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\View\Component;

class PollsSection extends Component
{
    /**
     * The polls shown in the section.
     *
     * @var Collection $polls
     */
    public Collection $polls;

    /**
     * Create the component.
     *
     * @param Anime|Manga|Game|LiveAction $model
     */
    public function __construct(Anime|Manga|Game|LiveAction $model)
    {
        $this->polls = TitlePolls::get($model);
    }

    /**
     * Whether the section has polls to show.
     *
     * @return bool
     */
    public function shouldRender(): bool
    {
        return $this->polls->isNotEmpty();
    }

    /**
     * Get the view that represents the component.
     *
     * @return View
     */
    public function render(): View
    {
        return view('components.polls-section');
    }
}
