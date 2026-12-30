<?php declare(strict_types=1);

namespace App\Enums;

use BenSampo\Enum\Enum;

/**
 * @method static RoomRemote OnePerson()
 * @method static RoomRemote Everyone()
 */
final class RoomRemote extends Enum
{
    const int OnePerson = 0;
    const int Everyone = 1;

    /**
     * Returns the localized name of who has the remote.
     *
     * @return string
     */
    public function title(): string
    {
        return match ($this->value) {
            self::Everyone => __('Everyone'),
            default => __('One Person'),
        };
    }

    /**
     * Returns the localized explanation of who has the remote.
     *
     * @return string
     */
    public function summary(): string
    {
        return match ($this->value) {
            self::Everyone => __('Anyone can play, pause and skip.'),
            default => __('You start with it and can pass it on.'),
        };
    }

    /**
     * Returns the name of the symbol of who has the remote.
     *
     * @return string
     */
    public function symbol(): string
    {
        return match ($this->value) {
            self::Everyone => 'globe',
            default => 'person_fill',
        };
    }
}
