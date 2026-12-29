<?php declare(strict_types=1);

namespace App\Enums;

use BenSampo\Enum\Enum;

/**
 * @method static StudioType Anime()
 * @method static StudioType Manga()
 * @method static StudioType Game()
 * @method static StudioType Act()
 * @method static StudioType Record()
 */
final class StudioType extends Enum
{
    const int Anime =   0;
    const int Manga =   1;
    const int Game =    2;
    const int Act =     3;
    const int Record =  4;

    /**
     * Get the description for an enum value.
     *
     * @param mixed $value
     * @return string
     */
    public static function getDescription(mixed $value): string
    {
        return match ((int) $value) {
            self::Anime => __('Anime'),
            self::Manga => __('Manga'),
            self::Game => __('Game'),
            self::Act => __('Act'),
            self::Record => __('Record (Studio)'),
        };
    }
}
