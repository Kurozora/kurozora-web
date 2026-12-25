<?php declare(strict_types=1);

namespace App\Enums;

use BenSampo\Enum\Enum;

/**
 * The kind of a manga volume.
 *
 * @method static VolumeKind Regular()
 * @method static VolumeKind Special()
 * @method static VolumeKind Season()
 */
final class VolumeKind extends Enum
{
    // A numbered volume of the series.
    const int Regular = 0;

    // A volume outside the numbering, such as volume 0 or a fan book.
    const int Special = 1;

    // A season of a webtoon, grouping its chapters like a volume.
    const int Season = 2;

    /**
     * The human-readable label of one of the enum members.
     *
     * @param mixed $value
     *
     * @return string
     */
    public static function getDescription(mixed $value): string
    {
        return match ($value) {
            self::Regular => __('Volume'),
            self::Special => __('Special Volume'),
            self::Season => __('Season'),
            default => parent::getDescription($value),
        };
    }
}
