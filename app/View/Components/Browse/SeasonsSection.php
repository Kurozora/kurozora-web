<?php

namespace App\View\Components\Browse;

use App\Enums\MediaCollection;
use App\Enums\SeasonOfYear;
use App\Enums\TitleType;
use App\Enums\UserLibraryKind;
use App\Models\Game;
use App\Models\Genre;
use App\Models\Manga;
use App\Models\Theme;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\View\Component;

class SeasonsSection extends Component
{
    /**
     * The library kind of the browsed titles.
     *
     * @var int $kind
     */
    public int $kind;

    /**
     * The class of the browsed titles.
     *
     * @var string $class
     */
    public string $class;

    /**
     * The media type of the section.
     *
     * @var TitleType $mediaType
     */
    public TitleType $mediaType;

    /**
     * The titles of the season.
     *
     * @var Collection $models
     */
    public Collection $models;

    /**
     * The URL that renders the section again.
     *
     * @var string $refreshUrl
     */
    public string $refreshUrl;

    /**
     * Create a new component instance.
     *
     * @param int       $kind
     * @param TitleType $mediaType
     * @param int       $seasonOfYear
     * @param int       $year
     */
    public function __construct(int $kind, TitleType $mediaType, int $seasonOfYear, int $year)
    {
        $this->kind = $kind;
        $this->class = UserLibraryKind::modelClass($kind);
        $this->mediaType = $mediaType;
        $this->models = $this->loadModels($seasonOfYear, $year);

        $seasonKey = SeasonOfYear::fromValue($seasonOfYear)->key;
        $this->refreshUrl = match ($kind) {
            UserLibraryKind::LiveAction => route('live-action.seasons.year.season.section', [$year, $seasonKey, 'mediaType' => $mediaType->value], false),
            UserLibraryKind::Game => route('games.seasons.year.season.section', [$year, $seasonKey, 'mediaType' => $mediaType->value], false),
            UserLibraryKind::Manga => route('manga.seasons.year.season.section', [$year, $seasonKey, 'mediaType' => $mediaType->value], false),
            UserLibraryKind::Novel => route('novels.seasons.year.season.section', [$year, $seasonKey, 'mediaType' => $mediaType->value], false),
            default => route('anime.seasons.year.season.section', [$year, $seasonKey, 'mediaType' => $mediaType->value], false),
        };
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
        return view('components.browse.seasons-section');
    }

    /**
     * Load the titles of the season.
     *
     * @param int $seasonOfYear
     * @param int $year
     *
     * @return Collection
     */
    protected function loadModels(int $seasonOfYear, int $year): Collection
    {
        $seasonOfYearKey = match ($this->class) {
            Game::class, Manga::class => 'publication_season',
            default => 'air_season'
        };
        $startedAtKey = match ($this->class) {
            Game::class => 'published_at',
            default => 'started_at'
        };
        $translationKey = (new $this->class)->getTranslationRelationKey();

        return UserLibraryKind::constrain($this->class::query(), $this->kind)->where([
            [$seasonOfYearKey, '=', $seasonOfYear],
            ['media_type_id', '=', $this->mediaType->value],
            [$startedAtKey, '>=', $year . '-01-01'],
            [$startedAtKey, '<=', $year . '-12-31'],
        ])
            ->with([
                'genres' => function ($query) {
                    $query->select([Genre::TABLE_NAME . '.id']);
                },
                'media' => function ($query) {
                    $query->where('collection_name', '=', MediaCollection::Poster);
                },
                'mediaStat',
                'themes' => function ($query) {
                    $query->select([Theme::TABLE_NAME . '.id']);
                },
                'translation' => function ($query) use ($translationKey) {
                    $query->select(['id', $translationKey, 'locale', 'title', 'tagline']);
                },
            ])
            ->when(auth()->user(), function ($query, $user) {
                $query->with(['library' => function ($query) use ($user) {
                    $query->where('user_id', '=', $user->id);
                }]);
            })
            ->get();
    }
}
