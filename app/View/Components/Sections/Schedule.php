<?php

namespace App\View\Components\Sections;

use App\Enums\ScheduleKind;
use App\Models\Anime;
use App\Models\Game;
use App\Models\LiveAction;
use App\Models\Manga;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\View\Component;

class Schedule extends Component
{
    /**
     * The kind of the scheduled models.
     *
     * @var ScheduleKind $kind
     */
    public ScheduleKind $kind;

    /**
     * The date of the schedule.
     *
     * @var Carbon $date
     */
    public Carbon $date;

    /**
     * The models scheduled on the date.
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
     * Create the component.
     *
     * @param ScheduleKind    $kind
     * @param Carbon          $date
     * @param Collection|null $models
     */
    public function __construct(ScheduleKind $kind, Carbon $date, ?Collection $models = null)
    {
        $this->kind = $kind;
        $this->date = $date;
        $this->models = $models ?? static::modelsFor($kind, $date);
        $this->refreshUrl = route('schedule.section', [
            'type' => $kind->type(),
            'date' => $date->toDateString(),
        ], false);
    }

    /**
     * Whether anything is scheduled on the date.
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
        return view('components.sections.schedule');
    }

    /**
     * Loads the models of the given kind scheduled on the given date.
     *
     * @param ScheduleKind $kind
     * @param Carbon       $date
     * @param bool         $withRelations
     *
     * @return Collection
     */
    public static function modelsFor(ScheduleKind $kind, Carbon $date, bool $withRelations = true): Collection
    {
        $query = match ($kind->value) {
            ScheduleKind::Manga, ScheduleKind::Novel => static::queryMangaSchedule($kind, $date),
            ScheduleKind::Game => static::queryGameSchedule($date),
            ScheduleKind::LiveAction => static::queryLiveActionSchedule($date),
            default => static::queryAnimeSchedule($date),
        };

        return $query->when($withRelations, fn ($query) => $query->with(static::relationsFor($kind)))
            ->get();
    }

    /**
     * The relations the scheduled models of the given kind need to render.
     *
     * @param ScheduleKind $kind
     *
     * @return array
     */
    public static function relationsFor(ScheduleKind $kind): array
    {
        $relations = match ($kind->value) {
            ScheduleKind::Anime => ['genres', 'latestAiredEpisode', 'media', 'mediaStat', 'nextEpisode', 'themes', 'translation'],
            default => ['genres', 'media', 'mediaStat', 'themes', 'translation'],
        };

        if ($user = auth()->user()) {
            $relations['library'] = function ($query) use ($user) {
                $query->where('user_id', '=', $user->id);
            };
        }

        return $relations;
    }

    /**
     * The anime airing on the given date.
     *
     * @param Carbon $date
     *
     * @return Builder
     */
    private static function queryAnimeSchedule(Carbon $date): Builder
    {
        return Anime::withSchedule([
            [
                'start' => $date->startOfDay()->toDateTimeString(),
                'end' => $date->endOfDay()->toDateTimeString()
            ]
        ])
            ->select(Anime::TABLE_NAME . '.*');
    }

    /**
     * The manga or novels publishing on the given date's weekday.
     *
     * @param ScheduleKind $kind
     * @param Carbon       $date
     *
     * @return Builder
     */
    private static function queryMangaSchedule(ScheduleKind $kind, Carbon $date): Builder
    {
        return Manga::ofLibraryKind($kind->value)
            ->withSchedule([$date->dayOfWeek])
            ->select(Manga::TABLE_NAME . '.*');
    }

    /**
     * The games releasing on the given date.
     *
     * @param Carbon $date
     *
     * @return Builder
     */
    private static function queryGameSchedule(Carbon $date): Builder
    {
        return Game::withSchedule([$date->startOfDay()->toDateString()])
            ->select(Game::TABLE_NAME . '.*');
    }

    /**
     * The live action titles releasing on the given date.
     *
     * @param Carbon $date
     *
     * @return Builder
     */
    private static function queryLiveActionSchedule(Carbon $date): Builder
    {
        return LiveAction::withSchedule([$date->toDateString()]);
    }
}
