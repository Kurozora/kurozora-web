<?php declare(strict_types=1);

namespace App\Enums;

use App\Models\Anime;
use App\Models\Character;
use App\Models\Episode;
use App\Models\Game;
use App\Models\Manga;
use App\Models\Studio;
use BenSampo\Enum\Enum;

/**
 * @method static MediaType Characters()
 * @method static MediaType Episodes()
 * @method static MediaType Games()
 * @method static MediaType Literatures()
 * @method static MediaType Shows()
 * @method static MediaType Studios()
 */
final class MediaType extends Enum
{
    const string Characters = 'characters';
    const string Episodes = 'episodes';
    const string Games = 'games';
    const string Literatures = 'literatures';
    const string Shows = 'shows';
    const string Studios = 'studios';

    /**
     * Get the model value of a media type.
     *
     * @return String
     */
    function toModel(): String
    {
        return match($this->value) {
            self::Characters => Character::class,
            self::Episodes => Episode::class,
            self::Games => Game::class,
            self::Literatures => Manga::class,
            self::Shows => Anime::class,
            self::Studios => Studio::class,
        };
    }
}
