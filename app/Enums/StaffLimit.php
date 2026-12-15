<?php declare(strict_types=1);

namespace App\Enums;

use BenSampo\Enum\Enum;

/**
 * @method static StaffLimit Approvals()
 * @method static StaffLimit Reverts()
 * @method static StaffLimit Timeouts()
 * @method static StaffLimit DeletesAndRestores()
 * @method static StaffLimit WholeEntityLocks()
 */
final class StaffLimit extends Enum
{
    const int Approvals          = 0;
    const int Reverts            = 1;
    const int Timeouts           = 2;
    const int DeletesAndRestores = 3;
    const int WholeEntityLocks   = 4;

    /**
     * The most actions a staff member can take in a minute.
     *
     * @return int|null
     */
    public function perMinute(): ?int
    {
        return match ($this->value) {
            self::Approvals => 30,
            self::Reverts => 10,
            default => null,
        };
    }

    /**
     * The most actions a staff member can take in a day.
     *
     * @return int
     */
    public function perDay(): int
    {
        return match ($this->value) {
            self::Approvals => 1000,
            self::Reverts => 300,
            self::Timeouts, self::WholeEntityLocks => 20,
            self::DeletesAndRestores => 10,
        };
    }

    /**
     * The message a staff member sees when the limit refuses an action.
     *
     * @return string
     */
    public function refusalMessage(): string
    {
        return match ($this->value) {
            self::Approvals => __('You’ve reached the limit for approving changes. Try again later.'),
            self::Reverts => __('You’ve reached the limit for reverting changes. Try again later.'),
            self::Timeouts => __('You’ve reached the daily limit for issuing timeouts. Try again later.'),
            self::DeletesAndRestores => __('You’ve reached the daily limit for deleting and restoring. Try again later.'),
            self::WholeEntityLocks => __('You’ve reached the daily limit for locking whole titles. Try again later.'),
        };
    }
}
