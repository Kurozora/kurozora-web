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
}
