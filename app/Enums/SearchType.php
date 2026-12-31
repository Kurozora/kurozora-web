<?php declare(strict_types=1);

namespace App\Enums;

use App\Models\Anime;
use App\Models\Character;
use App\Models\Episode;
use App\Models\Franchise;
use App\Models\Game;
use App\Models\LiveAction;
use App\Models\Manga;
use App\Models\Person;
use App\Models\Platform;
use App\Models\Post;
use App\Models\Song;
use App\Models\Studio;
use App\Models\Tag;
use App\Models\Tool;
use App\Models\User;
use BenSampo\Enum\Enum;

/**
 * @method static SearchType Characters()
 * @method static SearchType Episodes()
 * @method static SearchType Franchises()
 * @method static SearchType Games()
 * @method static SearchType LiveAction()
 * @method static SearchType Literatures()
 * @method static SearchType Novels()
 * @method static SearchType People()
 * @method static SearchType Platforms()
 * @method static SearchType Posts()
 * @method static SearchType Shows()
 * @method static SearchType Songs()
 * @method static SearchType Studios()
 * @method static SearchType Tags()
 * @method static SearchType Tools()
 * @method static SearchType Users()
 */
final class SearchType extends Enum
{
    const string Characters = 'characters';
    const string Episodes = 'episodes';
    const string Franchises = 'franchises';
    const string Games = 'games';
    const string LiveAction = 'live-action';
    const string Literatures = 'literatures';
    const string Novels = 'novels';
    const string People = 'people';
    const string Platforms = 'platforms';
    const string Posts = 'posts';
    const string Shows = 'shows';
    const string Songs = 'songs';
    const string Studios = 'studios';
    const string Tags = 'tags';
    const string Tools = 'tools';
    const string Users = 'users';

    /**
     * The searched model of the given type.
     *
     * @param string $type
     *
     * @return string
     */
    public static function modelClass(string $type): string
    {
        return match ($type) {
            self::Shows => Anime::class,
            self::Literatures, self::Novels => Manga::class,
            self::Games => Game::class,
            self::LiveAction => LiveAction::class,
            self::Characters => Character::class,
            self::Episodes => Episode::class,
            self::Posts => Post::class,
            self::People => Person::class,
            self::Platforms => Platform::class,
            self::Songs => Song::class,
            self::Studios => Studio::class,
            self::Tags => Tag::class,
            self::Franchises => Franchise::class,
            self::Tools => Tool::class,
            self::Users => User::class,
        };
    }

    /**
     * The library kind the titles of the given type belong to.
     *
     * @param string $type
     *
     * @return int|null
     */
    public static function libraryKind(string $type): ?int
    {
        return match ($type) {
            self::Shows => UserLibraryKind::Anime,
            self::Literatures => UserLibraryKind::Manga,
            self::Novels => UserLibraryKind::Novel,
            self::Games => UserLibraryKind::Game,
            self::LiveAction => UserLibraryKind::LiveAction,
            default => null,
        };
    }

    /**
     * Get all or a custom set of the enum values.
     *
     * @param string|string[]|null $keys
     *
     * @return array
     */
    public static function getWebValues(SearchScope|array|string|null $keys = null): array
    {
        return match($keys->value ?? $keys) {
            SearchScope::Library => [
                SearchType::Shows,
                SearchType::Literatures,
                SearchType::Novels,
                SearchType::Games,
                SearchType::LiveAction,
            ],
            SearchScope::Kurozora => [
                SearchType::Shows,
                SearchType::Literatures,
                SearchType::Novels,
                SearchType::Games,
                SearchType::LiveAction,
                SearchType::Episodes,
                SearchType::Characters,
                SearchType::People,
                SearchType::Songs,
                SearchType::Studios,
                SearchType::Users,
                SearchType::Posts,
            ],
            default => parent::getValues($keys)
        };
    }

    /**
     * Get the enum as an array formatted for a web version select.
     *
     * @param SearchScope|string|null $scope
     * @return array
     */
    public static function asWebSelectArray(SearchScope|string|null $scope = null): array
    {
        $selectArray = [
            SearchType::Shows => __('Anime'),
            SearchType::Literatures => __('Manga'),
            SearchType::Novels => __('Novels'),
            SearchType::Games => __('Games'),
            SearchType::LiveAction => __('Live Action'),
        ];

        if ($scope != SearchScope::Library || ($scope instanceof SearchScope && $scope->value != SearchScope::Library)) {
            $selectArray[SearchType::Episodes] = __('Episodes');
            $selectArray[SearchType::Characters] = __('Characters');
            $selectArray[SearchType::People] = __('People');
            $selectArray[SearchType::Songs] = __('Songs');
            $selectArray[SearchType::Studios] = __('Studios');
            $selectArray[SearchType::Users] = __('Users');
            $selectArray[SearchType::Posts] = __('Posts');
        }

        return $selectArray;
    }
}
