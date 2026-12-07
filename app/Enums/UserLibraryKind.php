<?php declare(strict_types=1);

namespace App\Enums;

use App\Models\Anime;
use App\Models\Game;
use App\Models\Manga;
use BenSampo\Enum\Enum;

/**
 * @method static UserLibraryKind Anime()
 * @method static UserLibraryKind Manga()
 * @method static UserLibraryKind Game()
 */
final class UserLibraryKind extends Enum
{
    const int Anime = 0;
    const int Manga = 1;
    const int Game = 2;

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
            self::Game => 'empty_game_library.webp',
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
            self::Game => __('No Games'),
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
            self::Game => __('Add a game to your :x list and it will show up here.', ['x' => $status]),
            default => __('Add a show to your :x list and it will show up here.', ['x' => $status]),
        };
    }
}
