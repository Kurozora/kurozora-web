<?php declare(strict_types=1);

namespace App\Enums;

use App\Models\Anime;
use App\Models\Game;
use App\Models\LiveAction;
use App\Models\Manga;
use App\Support\ClientKinds;
use BenSampo\Enum\Enum;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Database\Query\JoinClause;

/**
 * @method static UserLibraryKind Anime()
 * @method static UserLibraryKind Manga()
 * @method static UserLibraryKind Game()
 * @method static UserLibraryKind LiveAction()
 * @method static UserLibraryKind Novel()
 */
final class UserLibraryKind extends Enum
{
    const int Anime = 0;
    const int Manga = 1;
    const int Game = 2;
    const int LiveAction = 3;
    const int Novel = 5;

    /**
     * The model class of the titles of the given kind.
     *
     * @param int $kind
     *
     * @return string
     */
    public static function modelClass(int $kind): string
    {
        return match ($kind) {
            self::Anime => Anime::class,
            self::Manga, self::Novel => Manga::class,
            self::Game => Game::class,
            self::LiveAction => LiveAction::class,
        };
    }

    /**
     * Whether manga and novels are shown apart to the client of the request.
     *
     * @return bool
     */
    public static function separatesNovels(): bool
    {
        return ClientKinds::includes(self::Novel);
    }

    /**
     * The kind the given title belongs to.
     *
     * @param Anime|Manga|Game|LiveAction $title
     *
     * @return int
     */
    public static function fromTitle(Anime|Manga|Game|LiveAction $title): int
    {
        return $title instanceof Manga && self::separatesNovels()
            ? $title->libraryKind()
            : self::fromMorphClass($title->getMorphClass());
    }

    /**
     * Limit the query for titles to the given kind.
     *
     * @param Builder|Relation $query
     * @param int              $kind
     *
     * @return Builder|Relation
     */
    public static function constrain(Builder|Relation $query, int $kind): Builder|Relation
    {
        return match ($kind) {
            self::Novel => $query->ofLibraryKind($kind),
            self::Manga => self::separatesNovels() ? $query->ofLibraryKind($kind) : $query,
            default => $query,
        };
    }

    /**
     * Limit the query for rows about titles to the given kind.
     *
     * @param Builder|QueryBuilder|Relation $query
     * @param int                           $kind
     * @param string                        $typeColumn
     * @param string                        $keyColumn
     *
     * @return Builder|QueryBuilder|Relation
     */
    public static function constrainMorph(Builder|QueryBuilder|Relation $query, int $kind, string $typeColumn, string $keyColumn): Builder|QueryBuilder|Relation
    {
        $query->where($typeColumn, '=', self::modelClass($kind));

        return match ($kind) {
            self::Manga, self::Novel => $kind === self::Novel || self::separatesNovels()
                ? $query->whereIn($keyColumn, fn (QueryBuilder $query) => $query
                    ->select('id')
                    ->from(Manga::TABLE_NAME)
                    ->whereIn('media_type_id', Manga::NOVEL_TYPES, not: $kind === self::Manga))
                : $query,
            default => $query,
        };
    }

    /**
     * Select what the kind of each row about a title depends on.
     *
     * @param Builder|Relation $query
     * @param string           $typeColumn
     * @param string           $keyColumn
     *
     * @return Builder|Relation
     */
    public static function selectKind(Builder|Relation $query, string $typeColumn, string $keyColumn): Builder|Relation
    {
        $mangas = Manga::TABLE_NAME;

        return $query
            ->leftJoin($mangas, function (JoinClause $join) use ($mangas, $typeColumn, $keyColumn) {
                $join->on($mangas . '.id', '=', $keyColumn)
                    ->where($typeColumn, '=', Manga::class);
            })
            ->selectRaw($mangas . '.media_type_id in (' . implode(', ', Manga::NOVEL_TYPES) . ') as is_novel');
    }

    /**
     * The kind of a row whose kind was selected.
     *
     * @param object $row
     * @param string $morphClass
     *
     * @return int
     */
    public static function fromRow(object $row, string $morphClass): int
    {
        return $row->is_novel && self::separatesNovels()
            ? self::Novel
            : self::fromMorphClass($morphClass);
    }

    /**
     * The trackable type each sync stream carries.
     *
     * @return array
     */
    public static function syncStreams(): array
    {
        return [
            'shows' => Anime::class,
            'literatures' => Manga::class,
            'games' => Game::class,
            'liveActions' => LiveAction::class,
        ];
    }

    /**
     * The kind value the given trackable type belongs to.
     *
     * @param string $morphClass
     *
     * @return int
     */
    public static function fromMorphClass(string $morphClass): int
    {
        return match ($morphClass) {
            Manga::class => self::Manga,
            Game::class => self::Game,
            LiveAction::class => self::LiveAction,
            default => self::Anime,
        };
    }

    /**
     * The file name of the empty library image of the kind.
     *
     * @return string
     */
    public function emptyLibraryImage(): string
    {
        return match ($this->value) {
            self::Manga => 'empty_manga_library.webp',
            self::Novel => 'empty_novel_library.webp',
            self::Game => 'empty_game_library.webp',
            self::LiveAction => 'empty_live_action_library.webp',
            default => 'empty_anime_library.webp',
        };
    }

    /**
     * The heading of the empty library of the kind.
     *
     * @return string
     */
    public function emptyLibraryHeading(): string
    {
        return match ($this->value) {
            self::Manga => __('No Manga'),
            self::Novel => __('No Novels'),
            self::Game => __('No Games'),
            self::LiveAction => __('No Live Action'),
            default => __('No Shows'),
        };
    }

    /**
     * The description of the empty library list of the kind.
     *
     * @param string $status
     *
     * @return string
     */
    public function emptyLibraryDescription(string $status): string
    {
        return match ($this->value) {
            self::Manga => __('Add a manga to your :x list and it will show up here.', ['x' => $status]),
            self::Novel => __('Add a novel to your :x list and it will show up here.', ['x' => $status]),
            self::Game => __('Add a game to your :x list and it will show up here.', ['x' => $status]),
            self::LiveAction => __('Add a live action to your :x list and it will show up here.', ['x' => $status]),
            default => __('Add a show to your :x list and it will show up here.', ['x' => $status]),
        };
    }
}
