<?php

namespace App\Livewire\Season;

use App\Enums\MediaCollection;
use App\Livewire\Edit\EntryEditForm;
use App\Models\Anime;
use App\Models\Episode;
use App\Models\Season;
use App\Support\EntryPresentation;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Computed;

class EditForm extends EntryEditForm
{
    /**
     * The column fields in each section of the form.
     *
     * @var array
     */
    const array SECTIONS = [
        'general' => ['number', 'tv_rating_id', 'is_nsfw'],
        'schedule' => ['started_at', 'ended_at'],
        'services' => ['tvdb_season', 'tvdb_episode_offset'],
        'children' => [],
        'images' => ['media.poster'],
    ];

    /**
     * The image collections edited on the form.
     *
     * @var string[]
     */
    const array IMAGE_COLLECTIONS = [MediaCollection::Poster];

    /**
     * The fields holding images and their order.
     *
     * @var string[]
     */
    const array IMAGE_FIELDS = ['media.poster'];

    /**
     * Prepare the component for a season, or for a new season of the anime.
     *
     * @param Season|null $season
     * @param Anime|null  $anime
     *
     * @return void
     */
    public function mount(?Season $season = null, ?Anime $anime = null): void
    {
        if ($season !== null) {
            $this->mountEntry($season);
            return;
        }

        $this->mountNewEntry(new Season, $anime, static::newEntryValues($anime));
    }

    /**
     * The values a new season of the anime starts with.
     *
     * @param Model $parent
     *
     * @return array
     */
    public static function newEntryValues(Model $parent): array
    {
        $lastSeason = Season::withoutGlobalScopes()
            ->where('anime_id', '=', $parent->getKey())
            ->whereNull('deleted_at')
            ->orderByDesc('number')
            ->first();
        $number = ($lastSeason?->number ?? 0) + 1;

        return [
            'number' => $number,
            'tv_rating_id' => $lastSeason?->tv_rating_id ?? $parent->getAttribute('tv_rating_id'),
            'is_nsfw' => $lastSeason?->is_nsfw ?? $parent->getAttribute('is_nsfw'),
            'translations.en.title' => 'Season ' . $number,
            'translations.ja.title' => 'シーズン' . $number,
        ];
    }

    /**
     * The season's episodes, each with a link to its own edit page.
     *
     * @return array
     */
    #[Computed]
    public function children(): array
    {
        $episodes = Episode::withoutGlobalScopes()
            ->with(['translation', ...EntryPresentation::withImages(MediaCollection::Banner)])
            ->where('season_id', '=', $this->entry->getKey())
            ->whereNull('deleted_at')
            ->orderBy('number')
            ->limit($this->childLimit + 1)
            ->get();

        return [
            'title' => __('Episodes'),
            'newURL' => route('seasons.episodes.create', $this->entry),
            'newLabel' => __('Add Episode'),
            'emptyText' => __('This season has no episodes yet.'),
            'items' => $episodes->take($this->childLimit)->map(fn (Episode $episode) => [
                'key' => $episode->id,
                'label' => $episode->title,
                'detail' => __('Episode :x · :y', ['x' => $episode->number, 'y' => $episode->started_at?->inUserTimezone()->isoFormat('ll') ?? __('Not aired yet')]),
                'image' => EntryPresentation::firstImage($episode, MediaCollection::Banner, 'episode_banner'),
                'isWide' => true,
                'editURL' => route('episodes.edit', $episode),
            ])->all(),
            'hasMore' => $episodes->count() > $this->childLimit,
            'actions' => auth()->user()?->can('edit-catalog') ? ['start-episode-tools' => __('Tools'), 'start-episode-renumbering' => __('Renumber')] : [],
        ];
    }

    /**
     * The names of the sections.
     *
     * @return array
     */
    #[Computed]
    public function sectionNames(): array
    {
        return [
            'general' => __('General'),
            'schedule' => __('Schedule'),
            'services' => __('TVDB'),
        ] + ($this->entry->exists ? [
            'children' => __('Episodes'),
            'images' => __('Images'),
        ] : []);
    }

    /**
     * The choices of each field picked from a list.
     *
     * @return array
     */
    #[Computed]
    public function options(): array
    {
        return [
            'tv_rating_id' => $this->tvRatingOptions(),
        ];
    }

    /**
     * The address of the season's page once the changes are submitted.
     *
     * @return string
     */
    protected function detailsURL(): string
    {
        return route('seasons.episodes', $this->entry);
    }

    /**
     * The address of the anime's seasons on its edit page.
     *
     * @return string
     */
    protected function parentURL(): string
    {
        return route('anime.edit', [$this->entry->anime()->withoutGlobalScopes()->first(), 'section' => 'seasons']);
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        return view('livewire.edit.entry-form');
    }
}
