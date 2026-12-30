<?php declare(strict_types=1);

namespace App\Enums;

use BenSampo\Enum\Enum;

/**
 * @method static PostBoardKind Grid()
 * @method static PostBoardKind TierList()
 * @method static PostBoardKind TopTen()
 * @method static PostBoardKind Challenge()
 */
final class PostBoardKind extends Enum
{
    const int Grid = 0;
    const int TierList = 1;
    const int TopTen = 2;
    const int Challenge = 3;

    /**
     * Returns the localized name of the kind.
     *
     * @return string
     */
    public function title(): string
    {
        return match ($this->value) {
            self::TierList => __('Tier List'),
            self::TopTen => __('Top 10'),
            self::Challenge => __('Challenge'),
            default => __('3x3'),
        };
    }

    /**
     * Returns the localized explanation of the kind.
     *
     * @return string
     */
    public function summary(): string
    {
        return match ($this->value) {
            self::TierList => __('Sort titles from S to F'),
            self::TopTen => __('Your favorites, in order'),
            self::Challenge => __('One title for each prompt'),
            default => __('Nine favorites, side by side'),
        };
    }

    /**
     * Returns the name boards of the kind have by default.
     *
     * @return string
     */
    public function defaultTitle(): string
    {
        return match ($this->value) {
            self::TierList => __('My Tier List'),
            self::TopTen => __('My Top 10'),
            self::Challenge => __('My Taste in 6 Prompts'),
            default => __('My 3x3'),
        };
    }

    /**
     * Returns the fewest items a board of the kind has.
     *
     * @return int
     */
    public function minimumItems(): int
    {
        return $this->is(self::TierList) ? 2 : $this->maximumItems();
    }

    /**
     * Returns the most items a board of the kind has.
     *
     * @return int
     */
    public function maximumItems(): int
    {
        return match ($this->value) {
            self::TierList => 50,
            self::TopTen => 10,
            self::Challenge => 6,
            default => 9,
        };
    }

    /**
     * Returns the localized prompts a challenge starts with.
     *
     * @return string[]
     */
    public static function defaultPrompts(): array
    {
        return [
            __('Comfort watch'),
            __('Best art'),
            __('Made me cry'),
            __('Coolest lead'),
            __('Underrated'),
            __('Most rewatched'),
        ];
    }
}
