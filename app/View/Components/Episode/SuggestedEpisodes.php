<?php

namespace App\View\Components\Episode;

use App\Models\Episode;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\View\Component;
use Meilisearch\Exceptions\CommunicationException;
use Meilisearch\Exceptions\TimeOutException;

class SuggestedEpisodes extends Component
{
    /**
     * The episode the suggestions are for.
     *
     * @var Episode $episode
     */
    public Episode $episode;

    /**
     * The suggested episodes.
     *
     * @var Collection $episodes
     */
    public Collection $episodes;

    /**
     * The URL that renders the section again.
     *
     * @var string|null $refreshUrl
     */
    public ?string $refreshUrl;

    /**
     * Create a new component instance.
     *
     * @param Episode     $episode
     * @param string|null $refreshUrl
     */
    public function __construct(Episode $episode, ?string $refreshUrl = null)
    {
        $this->episode = $episode;
        $this->refreshUrl = $refreshUrl;
        $this->episodes = $this->loadEpisodes();
    }

    /**
     * Whether the component should be rendered.
     *
     * @return bool
     */
    public function shouldRender(): bool
    {
        return $this->episodes->isNotEmpty();
    }

    /**
     * Get the view that represents the component.
     *
     * @return View
     */
    public function render(): View
    {
        return view('components.episode.suggested-episodes');
    }

    /**
     * Load the suggested episodes.
     *
     * @return Collection
     */
    protected function loadEpisodes(): Collection
    {
        if (trim((string) $this->episode->title) === '') {
            return collect();
        }

        try {
            return $this->episode->searchSimilar()
                ->query(function ($query) {
                    $query->with([
                        'anime' => function ($query) {
                            $query->with([
                                'media',
                                'translation',
                            ]);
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
                    });
                })
                ->get();
        } catch (CommunicationException | TimeOutException $exception) {
            report($exception);

            return collect();
        }
    }
}
