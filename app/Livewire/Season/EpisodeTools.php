<?php

namespace App\Livewire\Season;

use App\Enums\EpisodeFillerKind;
use App\Enums\TvRating;
use App\Models\Episode;
use App\Models\Season;
use App\Services\EpisodeToolsService;
use App\Support\ContributionFormatter;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Symfony\Component\HttpKernel\Exception\HttpException;

class EpisodeTools extends Component
{
    /**
     * The most rows the preview lists.
     *
     * @var int
     */
    const int PREVIEW_LIMIT = 100;

    /**
     * The season whose episodes the tools change.
     *
     * @var Season $season
     */
    #[Locked]
    public Season $season;

    /**
     * Whether the tools dialog is open.
     *
     * @var bool $isUsingTools
     */
    public bool $isUsingTools = false;

    /**
     * The tool in use.
     *
     * @var string $tool
     */
    public string $tool = EpisodeToolsService::ADD;

    /**
     * The tool's options.
     *
     * @var array $options
     */
    public array $options = [];

    /**
     * Why the tool is used.
     *
     * @var string $note
     */
    public string $note = '';

    /**
     * Prepare the component.
     *
     * @param Season $season
     *
     * @return void
     */
    public function mount(Season $season): void
    {
        abort_unless(auth()->user()?->can('edit-catalog'), 403);

        $this->season = $season;
    }

    /**
     * The names of the tools keyed by tool.
     *
     * @return array
     */
    #[Computed]
    public function toolNames(): array
    {
        return [
            EpisodeToolsService::ADD => __('Add Episodes'),
            EpisodeToolsService::SHIFT => __('Move Air Dates'),
            EpisodeToolsService::FILLER => __('Mark Filler'),
            EpisodeToolsService::PREMIERE => __('Mark Premiere and Finale'),
            EpisodeToolsService::COPY => __('Set for Every Episode'),
            EpisodeToolsService::MOVE => __('Move to Another Season'),
            EpisodeToolsService::LINKS => __('Rebuild Previous and Next Links'),
            EpisodeToolsService::TVDB => __('Fill Missing Text from TVDB'),
        ];
    }

    /**
     * What the tool does.
     *
     * @return string
     */
    #[Computed]
    public function description(): string
    {
        return match ($this->tool) {
            EpisodeToolsService::ADD => __('Adds episodes after the last one with the next numbers, numbered titles, and air dates the days apart.'),
            EpisodeToolsService::SHIFT => __('Moves the air dates of an episode and every later one. Fewer than 0 days moves them earlier.'),
            EpisodeToolsService::FILLER => __('Marks a range of episodes as filler, canon, or a mix.'),
            EpisodeToolsService::PREMIERE => __('Marks the first episode as the premiere and the last as the finale, and unmarks the rest.'),
            EpisodeToolsService::COPY => __('Gives every episode of the season the same value.'),
            EpisodeToolsService::MOVE => __('Moves a range of episodes to another season, or to a new season right after this one. Later episodes move up to close the gap.'),
            EpisodeToolsService::LINKS => __('Links each episode to the one before and after it, in overall order.'),
            default => __('Fills titles and synopses the episodes lack from TVDB in the background. Text the episodes already have stays.'),
        };
    }

    /**
     * The inputs of the tool's options.
     *
     * @return array Each input's key, name, kind, placeholder and choices.
     */
    public function optionFields(): array
    {
        $number = fn (string $key, string $name, string $placeholder) => ['key' => $key, 'name' => $name, 'kind' => 'number', 'placeholder' => $placeholder, 'choices' => null];
        $choice = fn (string $key, string $name, array $choices) => [
            'key' => $key,
            'name' => $name,
            'kind' => 'choice',
            'placeholder' => null,
            'choices' => collect($choices)->map(fn (string $choiceName, int|string $value) => ['value' => (string) $value, 'name' => $choiceName])->values()->all(),
        ];

        return match ($this->tool) {
            EpisodeToolsService::ADD => [
                $number('count', __('Episodes'), '12'),
                ['key' => 'first_aired_at', 'name' => __('First Airs in Japan'), 'kind' => 'dateTime', 'placeholder' => null, 'choices' => null],
                $number('interval_days', __('Days Apart'), '7'),
            ],
            EpisodeToolsService::SHIFT => [
                $number('from_number', __('From Episode'), '1'),
                $number('days', __('Days'), '7'),
            ],
            EpisodeToolsService::FILLER => [
                $number('from_number', __('From Episode'), '30'),
                $number('to_number', __('To Episode'), '45'),
                $choice('filler_kind', __('Kind'), $this->fillerKinds()),
            ],
            EpisodeToolsService::COPY => [
                $choice('field', __('Field'), ['duration' => __('Duration'), 'tv_rating_id' => __('TV Rating'), 'is_nsfw' => __('NSFW')]),
                match ($this->options['field'] ?? '') {
                    'tv_rating_id' => $choice('value', __('Value'), $this->tvRatings()),
                    'is_nsfw' => $choice('value', __('Value'), [0 => __('No'), 1 => __('Yes')]),
                    default => $number('value', __('Value'), '1440'),
                },
            ],
            EpisodeToolsService::MOVE => [
                $number('from_number', __('From Episode'), '13'),
                $number('to_number', __('To Episode'), '24'),
                $choice('target', __('Season'), $this->targetSeasons()),
            ],
            default => [],
        };
    }

    /**
     * The seasons episodes can move to.
     *
     * @return array
     */
    #[Computed]
    public function targetSeasons(): array
    {
        return [EpisodeToolsService::NEW_SEASON => __('New Season')] + Season::withoutGlobalScopes()
            ->with('translation')
            ->where('anime_id', '=', $this->season->anime_id)
            ->whereKeyNot($this->season->id)
            ->whereNull('deleted_at')
            ->orderBy('number')
            ->get()
            ->mapWithKeys(fn (Season $season) => [$season->id => $season->title])
            ->all();
    }

    /**
     * The filler kinds keyed by value.
     *
     * @return array
     */
    #[Computed]
    public function fillerKinds(): array
    {
        return collect(EpisodeFillerKind::getValues())
            ->mapWithKeys(fn (int $fillerKind) => [$fillerKind => EpisodeFillerKind::getDescription($fillerKind)])
            ->all();
    }

    /**
     * The TV ratings keyed by ID.
     *
     * @return array
     */
    #[Computed]
    public function tvRatings(): array
    {
        return collect(TvRating::getInstances())
            ->mapWithKeys(fn (TvRating $tvRating) => [$tvRating->value => $tvRating->fullName(' · ')])
            ->all();
    }

    /**
     * What the tool would do.
     *
     * @return array
     */
    #[Computed]
    public function plan(): array
    {
        return app(EpisodeToolsService::class)->plan($this->season, $this->tool, $this->options);
    }

    /**
     * The rows of the preview.
     *
     * @return Collection
     */
    #[Computed]
    public function previewRows(): Collection
    {
        $plan = $this->plan;
        $formatter = ContributionFormatter::forFields((new Episode)->setAttribute('season_id', $this->season->id), collect($plan['changes'])
            ->flatMap(fn (array $change) => collect($change['values'])->map(fn (array $value, string $key) => [$key, $value[1]])->values())
            ->groupBy(0)
            ->map(fn (Collection $values) => $values->pluck(1)->unique()->values()->all())
            ->all());
        $rows = collect();

        if ($plan['newSeason'] !== null) {
            $rows->push(['key' => 'new-season', 'title' => $plan['newSeason']['translations.en.title'], 'detail' => __('Added')]);
        }

        foreach ($plan['seasonChanges'] as $seasonChange) {
            $rows->push([
                'key' => 'season-' . $seasonChange['season']->id,
                'title' => $seasonChange['season']->title,
                'detail' => __('Becomes season :x', ['x' => $seasonChange['values']['number'][1]]),
            ]);
        }

        foreach ($plan['creates'] as $index => $values) {
            $rows->push([
                'key' => 'create-' . $index,
                'title' => $values['translations.en.title'],
                'detail' => isset($values['started_at'])
                    ? __('Episode :x · :y', ['x' => $values['number'], 'y' => $this->japanTime($values['started_at'])])
                    : __('Episode :x', ['x' => $values['number']]),
            ]);
        }

        foreach ($plan['changes'] as $change) {
            $rows->push([
                'key' => 'change-' . $change['episode']->id,
                'title' => $change['episode']->title,
                'detail' => $this->changeDetail($change['values'], $formatter),
            ]);
        }

        foreach ($plan['missing'] as $missing) {
            $rows->push([
                'key' => 'missing-' . $missing['episode']->id,
                'title' => $missing['episode']->title,
                'detail' => match ($missing['fields']) {
                    ['title', 'synopsis'] => __('No title or synopsis'),
                    ['title'] => __('No title'),
                    default => __('No synopsis'),
                },
            ]);
        }

        if (!empty($plan['linkChanges'])) {
            Episode::withoutGlobalScopes()
                ->with('translations')
                ->whereKey(array_slice(array_keys($plan['linkChanges']), 0, self::PREVIEW_LIMIT))
                ->get()
                ->each(fn (Episode $episode) => $rows->push(['key' => 'links-' . $episode->id, 'title' => $episode->title, 'detail' => __('New links')]));
        }

        return $rows->take(self::PREVIEW_LIMIT);
    }

    /**
     * How many episodes the tool changes in words.
     *
     * @return string
     */
    #[Computed]
    public function summary(): string
    {
        $plan = $this->plan;

        if (!empty($plan['blockers'])) {
            return __('Nothing changes');
        }

        if ($plan['newSeason'] !== null) {
            return trans_choice('{1} 1 episode moves to a new season|[2,*] :count episodes move to a new season', count(array_filter($plan['changes'], fn (array $change) => array_key_exists('season_id', $change['values']))));
        }

        return match ($this->tool) {
            EpisodeToolsService::ADD => trans_choice('{0} No episodes are added|{1} 1 episode is added|[2,*] :count episodes are added', count($plan['creates'])),
            EpisodeToolsService::LINKS => trans_choice('{0} Every link is right|{1} 1 episode gets new links|[2,*] :count episodes get new links', count($plan['linkChanges'])),
            EpisodeToolsService::TVDB => trans_choice('{0} No episodes are missing text|{1} 1 episode is missing text|[2,*] :count episodes are missing text', count($plan['missing'])),
            default => trans_choice('{0} No episodes change|{1} 1 episode changes|[2,*] :count episodes change', count($plan['changes'])),
        };
    }

    /**
     * Whether the tool has something to do.
     *
     * @return bool
     */
    #[Computed]
    public function canApply(): bool
    {
        $plan = $this->plan;

        return empty($plan['blockers']) && (!empty($plan['changes']) || !empty($plan['creates']) || !empty($plan['missing']) || !empty($plan['linkChanges']));
    }

    /**
     * Whether the tool's changes take a note.
     *
     * @return bool
     */
    #[Computed]
    public function takesNote(): bool
    {
        return in_array($this->tool, EpisodeToolsService::RECORDED_TOOLS, true);
    }

    /**
     * Open the tools.
     *
     * @return void
     */
    #[On('start-episode-tools')]
    public function startTools(): void
    {
        $this->resetErrorBag();
        $this->tool = EpisodeToolsService::ADD;
        $this->options = $this->defaultOptions();
        $this->note = '';
        $this->forgetPlan();
        $this->isUsingTools = true;
    }

    /**
     * Keep the tool to one that exists.
     *
     * @return void
     */
    public function updatedTool(): void
    {
        if (!in_array($this->tool, EpisodeToolsService::TOOLS, true)) {
            $this->tool = EpisodeToolsService::ADD;
        }

        $this->resetErrorBag();
        $this->forgetPlan();
    }

    /**
     * Give a newly picked field its current value.
     *
     * @param mixed  $value
     * @param string $key
     *
     * @return void
     */
    public function updatedOptions(mixed $value, string $key): void
    {
        if ($key === 'field') {
            $this->options['value'] = $this->currentValues()[$value] ?? '';
        }

        $this->forgetPlan();
    }

    /**
     * Run the tool.
     *
     * @param EpisodeToolsService $episodeToolsService
     *
     * @return void
     */
    public function apply(EpisodeToolsService $episodeToolsService): void
    {
        $this->resetErrorBag();

        try {
            $count = $episodeToolsService->apply($this->season, $this->tool, $this->options, auth()->user(), $this->takesNote ? trim($this->note) : null);
        } catch (ValidationException $exception) {
            $this->addError('note', collect($exception->errors())->flatten()->first());
            return;
        } catch (AuthorizationException|HttpException $exception) {
            $this->addError('note', $exception->getMessage());
            return;
        }

        session()->flash('success', match ($this->tool) {
            EpisodeToolsService::TVDB => __('TVDB is filling the missing text. It shows in the episodes’ history as it arrives.'),
            EpisodeToolsService::LINKS => trans_choice('{1} 1 episode got new links.|[2,*] :count episodes got new links.', $count),
            default => trans_choice('{1} 1 episode was changed.|[2,*] :count episodes were changed.', $count),
        });
        $this->redirect(route('seasons.edit', [$this->season, 'section' => 'children']), navigate: true);
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        return view('livewire.season.episode-tools');
    }

    /**
     * The options each tool starts with.
     *
     * @return array
     */
    private function defaultOptions(): array
    {
        $lastEpisode = $this->lastEpisode();
        $lastStartedAt = $lastEpisode?->getRawOriginal('started_at');

        return [
            'count' => 1,
            'interval_days' => 7,
            'first_aired_at' => $lastStartedAt === null ? '' : Carbon::parse($lastStartedAt, config('app.timezone'))->addWeek()->setTimezone('Asia/Tokyo')->format('Y-m-d\TH:i'),
            'from_number' => $lastEpisode?->number ?? 1,
            'to_number' => $lastEpisode?->number ?? 1,
            'days' => 7,
            'filler_kind' => EpisodeFillerKind::Filler,
            'field' => 'duration',
            'value' => $this->currentValues()['duration'],
            'target' => EpisodeToolsService::NEW_SEASON,
        ];
    }

    /**
     * The last episode's values of the fields the copy tool sets.
     *
     * @return array
     */
    private function currentValues(): array
    {
        $lastEpisode = $this->lastEpisode();

        return [
            'duration' => $lastEpisode?->duration ?? '',
            'tv_rating_id' => $lastEpisode?->tv_rating_id ?? $this->season->tv_rating_id,
            'is_nsfw' => (int) ($lastEpisode?->is_nsfw ?? $this->season->is_nsfw),
        ];
    }

    /**
     * The season's last live episode.
     *
     * @return Episode|null
     */
    private function lastEpisode(): ?Episode
    {
        return Episode::withoutGlobalScopes()
            ->where('season_id', '=', $this->season->id)
            ->whereNull('deleted_at')
            ->orderByDesc('number')
            ->first(['id', 'number', 'started_at', 'duration', 'tv_rating_id', 'is_nsfw']);
    }

    /**
     * The change of an episode in words.
     *
     * @param array                 $values
     * @param ContributionFormatter $formatter
     *
     * @return string
     */
    private function changeDetail(array $values, ContributionFormatter $formatter): string
    {
        if (array_key_exists('season_id', $values)) {
            return __(':x, episode :y', [
                'x' => $values['season_id'][1] === null ? __('New season') : ($this->targetSeasons[$values['season_id'][1]] ?? ''),
                'y' => $values['number'][1] ?? $values['number'][0] ?? '',
            ]);
        }

        if (array_key_exists('started_at', $values)) {
            return __(':x to :y', ['x' => $this->japanTime($values['started_at'][0]), 'y' => $this->japanTime($values['started_at'][1])]);
        }

        return collect($values)
            ->map(fn (array $value, string $key) => match ($key) {
                'number' => __('Episode :x to :y', ['x' => $value[0], 'y' => $value[1]]),
                'is_premiere' => $value[1] ? __('Premiere') : __('Not the premiere'),
                'is_finale' => $value[1] ? __('Finale') : __('Not the finale'),
                default => $formatter->fieldValue($key, $value[1]) ?? (string) $value[1],
            })
            ->implode(' · ');
    }

    /**
     * A stored date and time as it reads in Japan.
     *
     * @param string|null $value
     *
     * @return string
     */
    private function japanTime(?string $value): string
    {
        return $value === null ? __('No date') : Carbon::parse($value, config('app.timezone'))->setTimezone('Asia/Tokyo')->translatedFormat('M j, Y H:i');
    }

    /**
     * Forget the plan so it's worked out again.
     *
     * @return void
     */
    private function forgetPlan(): void
    {
        unset($this->plan, $this->previewRows, $this->summary, $this->canApply, $this->description, $this->takesNote);
    }
}
