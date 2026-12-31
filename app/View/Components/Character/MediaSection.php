<?php

namespace App\View\Components\Character;

use App\Models\Anime;
use App\Models\Character;
use App\Models\Episode;
use App\Models\Game;
use App\Models\LiveAction;
use App\Models\Manga;
use App\Models\Person;
use App\Models\Song;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\View\Component;

class MediaSection extends Component
{
    /**
     * The character whose related models are shown.
     *
     * @var Character $character
     */
    public Character $character;

    /**
     * The class of the related models.
     *
     * @var string $type
     */
    public string $type;

    /**
     * The title of the section.
     *
     * @var string $title
     */
    public string $title;

    /**
     * The URL of the full list.
     *
     * @var string $seeAllUrl
     */
    public string $seeAllUrl;

    /**
     * The URL that re-renders the section.
     *
     * @var string $refreshUrl
     */
    public string $refreshUrl;

    /**
     * The related models.
     *
     * @var Collection $models
     */
    public Collection $models;

    /**
     * Create a new component instance.
     *
     * @param Character $character
     * @param string    $type
     */
    public function __construct(Character $character, string $type)
    {
        $this->character = $character;
        $this->type = $type;
        $this->title = match ($type) {
            Anime::class => __('Anime'),
            Episode::class => __('Episode Appearances'),
            Person::class => __('People'),
            Manga::class => __('Manga'),
            Game::class => __('Games'),
            LiveAction::class => __('Live Action'),
            Song::class => __('Songs'),
        };
        $this->seeAllUrl = match ($type) {
            Anime::class => route('characters.anime', $character),
            Episode::class => route('characters.episodes', $character),
            Person::class => route('characters.people', $character),
            Manga::class => route('characters.manga', $character),
            Game::class => route('characters.games', $character),
            LiveAction::class => route('characters.live-action', $character),
            Song::class => route('characters.songs', $character),
        };
        $this->refreshUrl = match ($type) {
            Anime::class => route('characters.section', [$character, 'anime'], false),
            Episode::class => route('characters.section', [$character, 'episodes'], false),
            Person::class => route('characters.section', [$character, 'people'], false),
            Manga::class => route('characters.section', [$character, 'manga'], false),
            Game::class => route('characters.section', [$character, 'games'], false),
            LiveAction::class => route('characters.section', [$character, 'live-action'], false),
            Song::class => route('characters.section', [$character, 'songs'], false),
        };
        $this->models = $this->loadModels();
    }

    /**
     * Whether the component should be rendered.
     *
     * @return bool
     */
    public function shouldRender(): bool
    {
        return $this->models->isNotEmpty();
    }

    /**
     * Get the view that represents the component.
     *
     * @return View
     */
    public function render(): View
    {
        return view('components.character.media-section');
    }

    /**
     * Load the related models.
     *
     * @return Collection
     */
    protected function loadModels(): Collection
    {
        return match ($this->type) {
            Anime::class => $this->character->anime()
                ->with(['genres', 'media', 'mediaStat', 'themes', 'translation'])
                ->when(auth()->user(), function ($query, $user) {
                    $query->with(['library' => function ($query) use ($user) {
                        $query->where('user_id', '=', $user->id);
                    }]);
                })
                ->limit(Character::MAXIMUM_RELATIONSHIPS_LIMIT)
                ->get(),
            Episode::class => $this->character->episodes()
                ->with([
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
                })
                ->orderBy(Episode::TABLE_NAME . '.started_at')
                ->limit(Character::MAXIMUM_RELATIONSHIPS_LIMIT)
                ->get(),
            Person::class => $this->character->people()
                ->with(['media'])
                ->limit(Character::MAXIMUM_RELATIONSHIPS_LIMIT)
                ->get(),
            Manga::class => $this->character->manga()
                ->with(['genres', 'media', 'mediaStat', 'themes', 'translation'])
                ->when(auth()->user(), function ($query, $user) {
                    $query->with(['library' => function ($query) use ($user) {
                        $query->where('user_id', '=', $user->id);
                    }]);
                })
                ->limit(Character::MAXIMUM_RELATIONSHIPS_LIMIT)
                ->get(),
            Game::class => $this->character->games()
                ->with(['genres', 'media', 'mediaStat', 'themes', 'translation'])
                ->when(auth()->user(), function ($query, $user) {
                    $query->with(['library' => function ($query) use ($user) {
                        $query->where('user_id', '=', $user->id);
                    }]);
                })
                ->limit(Character::MAXIMUM_RELATIONSHIPS_LIMIT)
                ->get(),
            LiveAction::class => $this->character->liveActions()
                ->with(['genres', 'media', 'mediaStat', 'themes', 'translation'])
                ->when(auth()->user(), function ($query, $user) {
                    $query->with(['library' => function ($query) use ($user) {
                        $query->where('user_id', '=', $user->id);
                    }]);
                })
                ->limit(Character::MAXIMUM_RELATIONSHIPS_LIMIT)
                ->get(),
            Song::class => $this->character->songs()
                ->with(['media', 'translation'])
                ->orderByDesc(Song::TABLE_NAME . '.view_count')
                ->limit(Character::MAXIMUM_RELATIONSHIPS_LIMIT)
                ->get(),
        };
    }
}
