<?php declare(strict_types=1);

namespace App\Enums;

use BenSampo\Enum\Enum;

/**
 * @method static NotificationGrouping Automatic()
 * @method static NotificationGrouping ByType()
 * @method static NotificationGrouping Off()
 */
final class NotificationGrouping extends Enum
{
    const int Automatic = 0;
    const int ByType = 1;
    const int Off = 2;

    /**
     * Get the description for an enum value.
     *
     * @param mixed $value
     *
     * @return string
     */
    public static function getDescription(mixed $value): string
    {
        return match ($value) {
            self::Automatic => __('Automatic'),
            self::ByType => __('By Type'),
            self::Off => __('Off'),
            default => parent::getDescription($value),
        };
    }
}
