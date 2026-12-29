<?php

namespace App\Enums;

use App\Models\User;
use BenSampo\Enum\Enum;

/**
 * @method static RatingComparison Higher()
 * @method static RatingComparison Alike()
 * @method static RatingComparison Lower()
 */
final class RatingComparison extends Enum
{
    const int Higher = 0;
    const int Alike = 1;
    const int Lower = 2;

    /**
     * Returns the comparison with the given name in links.
     *
     * @param string|null $slug
     *
     * @return static|null
     */
    public static function fromSlug(?string $slug): ?static
    {
        $key = ucfirst($slug ?? '');

        return self::hasKey($key) ? self::fromKey($key) : null;
    }

    /**
     * Returns the name of the comparison in links.
     *
     * @return string
     */
    public function slug(): string
    {
        return strtolower($this->key);
    }

    /**
     * Returns the title of the comparison.
     *
     * @param User $user
     *
     * @return string
     */
    public function title(User $user): string
    {
        return match ($this->value) {
            self::Higher => __('You rated higher'),
            self::Alike => __('Rated alike'),
            self::Lower => __(':x rated higher', ['x' => $user->username]),
        };
    }

    /**
     * Returns the color of the comparison in charts.
     *
     * @return string
     */
    public function color(): string
    {
        return match ($this->value) {
            self::Higher => '#1098ad',
            self::Alike => '#868e96',
            self::Lower => '#e8590c',
        };
    }
}
