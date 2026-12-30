<?php

namespace App\Livewire\Episode;

use App\Enums\EpisodeFillerKind;
use App\Enums\MediaCollection;
use App\Livewire\Edit\EntryEditForm;
use App\Models\Episode;
use App\Models\Season;
use App\Support\EntryPresentation;
use Carbon\Carbon;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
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
        'general' => ['number', 'number_total', 'duration', 'filler_kind', 'is_special', 'is_premiere', 'is_finale', 'tv_rating_id', 'is_nsfw', 'is_verified', 'previous_episode_id', 'next_episode_id'],
        'schedule' => ['started_at', 'ended_at'],
        'segments' => ['opening_start', 'opening_end', 'ending_start', 'ending_end', 'recap_start', 'recap_end'],
        'people' => ['cast', 'staff'],
        'videos' => ['videos'],
        'images' => ['media.banner'],
    ];

    /**
     * The fields edited one row at a time.
     *
     * @var string[]
     */
    const array ROW_FIELDS = ['cast', 'staff', 'videos'];

    /**
     * The fields that hold one entry picked by search.
     *
     * @var string[]
     */
    const array ENTRY_FIELDS = ['previous_episode_id', 'next_episode_id'];

    /**
     * The image collections edited on the form.
     *
     * @var string[]
     */
    const array IMAGE_COLLECTIONS = [MediaCollection::Banner];

    /**
     * The fields holding images and their order.
     *
     * @var string[]
     */
    const array IMAGE_FIELDS = ['media.banner'];

    /**
     * Prepare the component for an episode, or for a new episode of the season.
     *
     * @param Episode|null $episode
     * @param Season|null  $season
     *
     * @return void
     */
    public function mount(?Episode $episode = null, ?Season $season = null): void
    {
        if ($episode !== null) {
            $this->mountEntry($episode);
            return;
        }

        $this->mountNewEntry(new Episode, $season, static::newEntryValues($season));
    }

    /**
     * The values a new episode of the season starts with.
     *
     * @param Model $parent
     *
     * @return array
     */
    public static function newEntryValues(Model $parent): array
    {
        $anime = $parent instanceof Season ? $parent->anime()->withoutGlobalScopes()->first() : null;
        $lastEpisode = Episode::withoutGlobalScopes()
            ->where('season_id', '=', $parent->getKey())
            ->whereNull('deleted_at')
            ->orderByDesc('number')
            ->first();
        $numberTotal = (int) Episode::withoutGlobalScopes()
            ->whereIn('season_id', Season::withoutGlobalScopes()->where('anime_id', '=', $parent->getAttribute('anime_id'))->select('id'))
            ->whereNull('deleted_at')
            ->max('number_total') + 1;
        $duration = $lastEpisode?->duration ?: $anime?->duration;

        // A new episode most likely airs a week after the last one.
        $startedAt = $lastEpisode?->getRawOriginal('started_at') === null
            ? null
            : Carbon::parse($lastEpisode->getRawOriginal('started_at'), config('app.timezone'))->addWeek();

        return [
            'number' => ($lastEpisode?->number ?? 0) + 1,
            'number_total' => $numberTotal,
            'duration' => $duration,
            'tv_rating_id' => $lastEpisode?->tv_rating_id ?? $parent->getAttribute('tv_rating_id'),
            'is_nsfw' => $lastEpisode?->is_nsfw ?? $parent->getAttribute('is_nsfw'),
            'started_at' => $startedAt?->toDateTimeString(),
            'ended_at' => $startedAt?->copy()->addSeconds((int) $duration)->toDateTimeString(),
            'translations.en.title' => 'Episode ' . $numberTotal,
            'translations.ja.title' => '第' . $numberTotal . '話',
        ];
    }

    /**
     * Check a field once it's changed, and wait for both ends of a segment.
     *
     * @param mixed  $value
     * @param string $key
     *
     * @return void
     */
    public function updatedValues(mixed $value, string $key): void
    {
        parent::updatedValues($value, $key);

        if (!in_array($key, static::SECTIONS['segments'], true)) {
            return;
        }

        $otherKey = str_ends_with($key, '_start')
            ? str_replace('_start', '_end', $key)
            : str_replace('_end', '_start', $key);

        $this->resetErrorBag('values.' . $otherKey);

        if (blank($this->values[$key]) !== blank($this->values[$otherKey])) {
            $this->resetErrorBag('values.' . $key);
        }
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
            'segments' => __('Opening, Ending & Recap'),
        ] + ($this->entry->exists ? [
            'people' => __('Cast & Staff'),
            'videos' => __('Videos'),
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
            'filler_kind' => EpisodeFillerKind::asSelectArray(),
            'tv_rating_id' => $this->tvRatingOptions(),
        ];
    }

    /**
     * The episodes matching the search of each link.
     *
     * @return array Each link's matches by field.
     */
    #[Computed]
    public function linkMatches(): array
    {
        return collect(static::ENTRY_FIELDS)
            ->mapWithKeys(fn (string $key) => [$key => $this->entryFieldMatches($key, $this->searches[$key] ?? '')])
            ->all();
    }

    /**
     * The episode each link points to.
     *
     * @return array Each link's episode by field.
     */
    #[Computed]
    public function linkedEpisodes(): array
    {
        return collect(static::ENTRY_FIELDS)
            ->mapWithKeys(fn (string $key) => [$key => (int) ($this->values[$key] ?? 0) === 0
                ? new EloquentCollection
                : Episode::withoutGlobalScopes()->with(['translation', ...EntryPresentation::withImages(MediaCollection::Banner)])->whereKey((int) $this->values[$key])->get()])
            ->all();
    }

    /**
     * Link the previous episode.
     *
     * @param int $episodeID
     *
     * @return void
     */
    public function pickPreviousEpisode(int $episodeID): void
    {
        $this->pickLink('previous_episode_id', $episodeID);
    }

    /**
     * Link the next episode.
     *
     * @param int $episodeID
     *
     * @return void
     */
    public function pickNextEpisode(int $episodeID): void
    {
        $this->pickLink('next_episode_id', $episodeID);
    }

    /**
     * Remove the link to the previous episode.
     *
     * @return void
     */
    public function clearPreviousEpisode(): void
    {
        $this->pickLink('previous_episode_id', null);
    }

    /**
     * Remove the link to the next episode.
     *
     * @return void
     */
    public function clearNextEpisode(): void
    {
        $this->pickLink('next_episode_id', null);
    }

    /**
     * The episodes a link can point to.
     *
     * @param string $key
     * @param string $search
     *
     * @return array Each episode's name, detail line and picture by ID.
     */
    protected function entryFieldMatches(string $key, string $search): array
    {
        return EntryPresentation::episodeLinkMatches($this->entry, $search, static::SEARCH_LIMIT);
    }

    /**
     * The cards of a section on the episode form.
     *
     * @param string $sectionKey
     *
     * @return array
     */
    protected function entryCards(string $sectionKey): array
    {
        if ($sectionKey !== 'general') {
            return parent::entryCards($sectionKey);
        }

        return [
            $this->translationCard(__('Title & Description')),
            $this->card('details', __('Details'), array_values(array_diff(static::SECTIONS['general'], static::ENTRY_FIELDS))),
            $this->card('links', __('Previous & Next Episodes'), static::ENTRY_FIELDS),
        ];
    }

    /**
     * Point a link at an episode, or at none.
     *
     * @param string   $key
     * @param int|null $episodeID
     *
     * @return void
     */
    private function pickLink(string $key, ?int $episodeID): void
    {
        if ($episodeID !== null && !array_key_exists($episodeID, $this->linkMatches[$key] ?? [])) {
            return;
        }

        $this->values[$key] = $episodeID ?? '';
        $this->searches[$key] = '';
        unset($this->linkMatches, $this->linkedEpisodes);
        $this->updatedValues($this->values[$key], $key);
    }

    /**
     * The address of the episode's page once the changes are submitted.
     *
     * @return string
     */
    protected function detailsURL(): string
    {
        return route('episodes.details', $this->entry);
    }

    /**
     * The address of the season's episodes on its edit page.
     *
     * @return string
     */
    protected function parentURL(): string
    {
        return route('seasons.edit', [$this->entry->season()->withoutGlobalScopes()->first(), 'section' => 'children']);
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
