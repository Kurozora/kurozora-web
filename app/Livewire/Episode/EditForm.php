<?php

namespace App\Livewire\Episode;

use App\Enums\EpisodeFillerKind;
use App\Enums\MediaCollection;
use App\Livewire\Edit\EntryEditForm;
use App\Models\Episode;
use App\Models\Season;
use Carbon\Carbon;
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
        'general' => ['number', 'number_total', 'duration', 'filler_kind', 'is_special', 'is_premiere', 'is_finale', 'tv_rating_id', 'is_nsfw', 'is_verified'],
        'schedule' => ['started_at', 'ended_at'],
        'images' => ['media.banner'],
    ];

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
        ] + ($this->entry->exists ? [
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
