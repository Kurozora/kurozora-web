<?php

namespace App\View\Components\Sections;

use App\Enums\ScheduleKind;
use App\Models\Anime;
use App\Models\Game;
use App\Models\Manga;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\View\Component;

class Schedule extends Component
{
    /**
     * The class of the scheduled models.
     *
     * @var string $type
     */
    public string $type;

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
     * @param string          $type
     * @param Carbon          $date
     * @param Collection|null $models
     */
    public function __construct(string $type, Carbon $date, ?Collection $models = null)
    {
        $this->type = $type;
        $this->date = $date;
        $this->models = $models ?? static::modelsFor($type, $date);
        $this->refreshUrl = route('schedule.section', [
            'type' => ScheduleKind::typeFor($type),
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
     * Loads the models of the given type scheduled on the given date.
     *
     * @param string $type
     * @param Carbon $date
     * @param bool   $withRelations
     *
     * @return Collection
     */
    public static function modelsFor(string $type, Carbon $date, bool $withRelations = true): Collection
    {
        $query = match ($type) {
            Anime::class => static::queryAnimeSchedule($date),
            Manga::class => static::queryMangaSchedule($date),
            Game::class => static::queryGameSchedule($date),
            default => null,
        };

        if ($query === null) {
            return collect();
        }

        return $query->when($withRelations, fn ($query) => $query->with(static::relationsFor($type)))
            ->get();
    }

    /**
     * The relations the scheduled models of the given type need to render.
     *
     * @param string $type
     *
     * @return array
     */
    public static function relationsFor(string $type): array
    {
        $relations = match ($type) {
            Anime::class => ['genres', 'latestAiredEpisode', 'media', 'mediaStat', 'nextEpisode', 'themes', 'translation', 'tvRating'],
            Manga::class, Game::class => ['genres', 'media', 'mediaStat', 'themes', 'translation', 'tvRating'],
            default => [],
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
     * @return \Illuminate\Database\Eloquent\Builder
     */
    private static function queryAnimeSchedule(Carbon $date)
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
     * The manga publishing on the given date's weekday.
     *
     * @param Carbon $date
     *
     * @return \Illuminate\Database\Eloquent\Builder
     */
    private static function queryMangaSchedule(Carbon $date)
    {
        return Manga::withSchedule([$date->dayOfWeek])
            ->select(Manga::TABLE_NAME . '.*');
    }

    /**
     * The games releasing on the given date.
     *
     * @param Carbon $date
     *
     * @return \Illuminate\Database\Eloquent\Builder
     */
    private static function queryGameSchedule(Carbon $date)
    {
        return Game::withSchedule([$date->startOfDay()->toDateString()])
            ->select(Game::TABLE_NAME . '.*');
    }
}
