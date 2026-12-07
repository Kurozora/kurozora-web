<?php declare(strict_types=1);

namespace App\Enums;

use BenSampo\Enum\Enum;

/**
 * @method static LibrarySortType None()
 * @method static LibrarySortType Alphabetically()
 * @method static LibrarySortType Popularity()
 * @method static LibrarySortType Date()
 * @method static LibrarySortType Rating()
 * @method static LibrarySortType MyRating()
 */
final class LibrarySortType extends Enum
{
    const int None = 0;
    const int Alphabetically = 1;
    const int Popularity = 2;
    const int Date = 3;
    const int Rating = 4;
    const int MyRating = 5;

    /**
     * Returns the description of the sort type.
     *
     * @param mixed $value
     *
     * @return string
     */
    public static function getDescription(mixed $value): string
    {
        return match ((int) $value) {
            self::MyRating => 'My Rating',
            default => parent::getDescription((int) $value),
        };
    }

    /**
     * The sort options of the sort type.
     *
     * @return int[]
     */
    public function sortOptions(): array
    {
        return match ($this->value) {
            self::Alphabetically => [LibrarySortOption::Ascending, LibrarySortOption::Descending],
            self::Popularity => [LibrarySortOption::Most, LibrarySortOption::Least],
            self::Date => [LibrarySortOption::Newest, LibrarySortOption::Oldest],
            self::Rating, self::MyRating => [LibrarySortOption::Best, LibrarySortOption::Worst],
            default => [LibrarySortOption::None],
        };
    }
}
