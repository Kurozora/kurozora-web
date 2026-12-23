<?php

namespace App\Services;

use App\Enums\AdaptedAnimeFilter;
use App\Enums\UserLibraryKind;
use App\Models\Anime;
use App\Models\Game;
use App\Models\Manga;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class TitleBrowseService
{
    /**
     * The model class of a kind of title.
     *
     * @param int $kind
     *
     * @return class-string<Anime|Manga|Game>
     */
    public function modelClass(int $kind): string
    {
        return match ($kind) {
            UserLibraryKind::Anime => Anime::class,
            UserLibraryKind::Manga => Manga::class,
            UserLibraryKind::Game => Game::class,
        };
    }

    /**
     * The column with the date a kind of title starts.
     *
     * @param int $kind
     *
     * @return string
     */
    public function dateColumn(int $kind): string
    {
        return match ($kind) {
            UserLibraryKind::Anime, UserLibraryKind::Manga => 'started_at',
            UserLibraryKind::Game => 'published_at',
        };
    }

    /**
     * The ID of the status a continuing title of a kind has.
     *
     * @param int $kind
     *
     * @return int
     */
    public function continuingStatusID(int $kind): int
    {
        return match ($kind) {
            UserLibraryKind::Anime => 3,
            UserLibraryKind::Manga => 8,
            UserLibraryKind::Game => 14,
        };
    }

    /**
     * The start date of the current season of the current year.
     *
     * @return Carbon
     */
    public function seasonStartDate(): Carbon
    {
        return Carbon::instance(season_of_year()->startDate())
            ->setYear(now()->year);
    }

    /**
     * The titles of a kind continuing this season, newest first.
     *
     * @param int $kind
     *
     * @return Builder
     */
    public function continuing(int $kind): Builder
    {
        $modelClass = $this->modelClass($kind);
        $table = $modelClass::TABLE_NAME;
        $dateColumn = $this->dateColumn($kind);

        return $modelClass::query()
            ->where([
                [$table . '.status_id', '=', $this->continuingStatusID($kind)],
                [$table . '.' . $dateColumn, '<=', $this->seasonStartDate()->toDateString()],
            ])
            ->orderByDesc($table . '.' . $dateColumn)
            ->orderByDesc($table . '.id');
    }

    /**
     * A random title of a kind.
     *
     * @param int $kind
     *
     * @return Model|null
     */
    public function randomTitle(int $kind): ?Model
    {
        return $this->modelClass($kind)::randomFirst();
    }

    /**
     * A random title of a kind that starts from yesterday on.
     *
     * @param int $kind
     *
     * @return Model|null
     */
    public function randomUpcoming(int $kind): ?Model
    {
        return $this->modelClass($kind)::where($this->dateColumn($kind), '>=', yesterday())
            ->randomFirst();
    }

    /**
     * A random title of a kind adapted to anime.
     *
     * @param int                $kind
     * @param AdaptedAnimeFilter $filter
     *
     * @return Model|null
     */
    public function randomAdapted(int $kind, AdaptedAnimeFilter $filter): ?Model
    {
        return $this->modelClass($kind)::adaptedToAnime($filter)
            ->inRandomOrder()
            ->first();
    }

    /**
     * A random title of a kind continuing this season.
     *
     * @param int $kind
     *
     * @return Model|null
     */
    public function randomContinuing(int $kind): ?Model
    {
        return $this->modelClass($kind)::where([
            ['status_id', '=', $this->continuingStatusID($kind)],
            [$this->dateColumn($kind), '<=', $this->seasonStartDate()->toDateString()],
        ])->randomFirst();
    }
}
