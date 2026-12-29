<?php declare(strict_types=1);

namespace App\Enums;

use BenSampo\Enum\Enum;

/**
 * @method static CharacterStatus Unknown()
 * @method static CharacterStatus Alive()
 * @method static CharacterStatus Deceased()
 * @method static CharacterStatus Missing()
 */
final class CharacterStatus extends Enum
{
    const int Unknown   = 0;
    const int Alive     = 1;
    const int Deceased  = 2;
    const int Missing   = 3;

    /**
     * Get the description for an enum value.
     *
     * @param mixed $value
     * @return string
     */
    public static function getDescription(mixed $value): string
    {
        return match ((int) $value) {
            self::Unknown => __('Unknown'),
            self::Alive => __('Alive'),
            self::Deceased => __('Deceased'),
            self::Missing => __('Missing (Character)'),
        };
    }
}
