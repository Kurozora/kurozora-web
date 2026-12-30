<?php declare(strict_types=1);

namespace App\Enums;

use BenSampo\Enum\Enum;

/**
 * @method static Importer MyAnimeList()
 * @method static Importer TheTVDB()
 * @method static Importer AnimeLists()
 * @method static Importer AnimeOfflineDatabase()
 * @method static Importer AnimePlanet()
 * @method static Importer AnimeFillerList()
 * @method static Importer IGDB()
 * @method static Importer VNDB()
 * @method static Importer YouTube()
 * @method static Importer Fixer()
 * @method static Importer MangaBaka()
 * @method static Importer Wikidata()
 * @method static Importer EpisodeSegments()
 */
final class Importer extends Enum
{
    const int MyAnimeList          = 0;
    const int TheTVDB              = 1;
    const int AnimeLists           = 2;
    const int AnimeOfflineDatabase = 3;
    const int AnimePlanet          = 4;
    const int AnimeFillerList      = 5;
    const int IGDB                 = 6;
    const int VNDB                 = 7;
    const int YouTube              = 8;
    const int Fixer                = 9;
    const int MangaBaka            = 10;
    const int Wikidata             = 11;
    const int EpisodeSegments      = 12;

    /**
     * The name of the importer.
     *
     * @param mixed $value
     *
     * @return string
     */
    public static function getDescription(mixed $value): string
    {
        return match ($value) {
            self::MyAnimeList => 'MyAnimeList',
            self::TheTVDB => 'TheTVDB',
            self::AnimeLists => 'anime-lists',
            self::AnimeOfflineDatabase => 'anime-offline-database',
            self::AnimePlanet => 'Anime-Planet',
            self::AnimeFillerList => 'Anime Filler List',
            self::IGDB => 'IGDB',
            self::VNDB => 'VNDB',
            self::YouTube => 'YouTube',
            self::Fixer => __('Automatic Fix'),
            self::MangaBaka => 'MangaBaka',
            self::Wikidata => 'Wikidata',
            self::EpisodeSegments => __('Episode Segments'),
            default => parent::getDescription($value),
        };
    }
}
