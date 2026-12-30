<?php declare(strict_types=1);

namespace App\Enums;

use BenSampo\Enum\Enum;

/**
 * @method static RoomAccess Link()
 * @method static RoomAccess Friends()
 * @method static RoomAccess Everyone()
 */
final class RoomAccess extends Enum
{
    const int Link = 0;
    const int Friends = 1;
    const int Everyone = 2;

    /**
     * Returns the localized name of the access.
     *
     * @return string
     */
    public function title(): string
    {
        return match ($this->value) {
            self::Friends => __('Friends'),
            self::Everyone => __('Everyone'),
            default => __('Anyone with the Link'),
        };
    }

    /**
     * Returns the localized explanation of the access.
     *
     * @return string
     */
    public function summary(): string
    {
        return match ($this->value) {
            self::Friends => __('People you follow who follow you back.'),
            self::Everyone => __('Listed under Rooms. No account needed.'),
            default => __('No account needed.'),
        };
    }

    /**
     * Returns the name of the access's symbol.
     *
     * @return string
     */
    public function symbol(): string
    {
        return match ($this->value) {
            self::Friends => 'person_fill',
            self::Everyone => 'globe',
            default => 'link',
        };
    }
}
