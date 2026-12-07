<?php declare(strict_types=1);

namespace App\Enums;

use BenSampo\Enum\Enum;

/**
 * @method static LibrarySortOption None()
 * @method static LibrarySortOption Ascending()
 * @method static LibrarySortOption Descending()
 * @method static LibrarySortOption Most()
 * @method static LibrarySortOption Least()
 * @method static LibrarySortOption Newest()
 * @method static LibrarySortOption Oldest()
 * @method static LibrarySortOption Worst()
 * @method static LibrarySortOption Best()
 */
final class LibrarySortOption extends Enum
{
    const int None = 0;
    const int Ascending = 1;
    const int Descending = 2;
    const int Most = 3;
    const int Least = 4;
    const int Newest = 5;
    const int Oldest = 6;
    const int Worst = 7;
    const int Best = 8;

    /**
     * Returns the description of the sort option.
     *
     * @param mixed $value
     *
     * @return string
     */
    public static function getDescription(mixed $value): string
    {
        return match ((int) $value) {
            self::Ascending => 'A-Z',
            self::Descending => 'Z-A',
            default => parent::getDescription((int) $value),
        };
    }
}
