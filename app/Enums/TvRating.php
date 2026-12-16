<?php declare(strict_types=1);

namespace App\Enums;

use BenSampo\Enum\Enum;
use BenSampo\Enum\Exceptions\InvalidEnumMemberException;

/**
 * @method static TvRating NotRated()
 * @method static TvRating AllAges()
 * @method static TvRating PG12()
 * @method static TvRating R15()
 * @method static TvRating R18()
 */
final class TvRating extends Enum
{
    const int NotRated = 1;
    const int AllAges = 2;
    const int PG12 = 3;
    const int R15 = 4;
    const int R18 = 5;

    /**
     * The short name of one of the enum members.
     *
     * @var string
     */
    public string $name;

    /**
     * Construct an Enum instance.
     *
     * @param mixed $enumValue
     * @return void
     * @throws InvalidEnumMemberException
     */
    public function __construct(mixed $enumValue)
    {
        parent::__construct($enumValue);

        $this->name = TvRating::getName($enumValue);
    }

    /**
     * Get the short name for an enum value.
     *
     * @param mixed $value
     * @return string
     */
    public static function getName(mixed $value): string
    {
        return match ((int) $value) {
            self::NotRated => 'NR',
            self::AllAges => 'G',
            self::PG12 => 'PG-12',
            self::R15 => 'R15+',
            self::R18 => 'R18+',
        };
    }

    /**
     * Get the description for an enum value
     *
     * @param mixed $value
     * @return string
     */
    public static function getDescription(mixed $value): string
    {
        return match ((int) $value) {
            self::NotRated => __('Not Rated'),
            self::AllAges => __('All Ages'),
            self::PG12 => __('Parental Guidance Suggested'),
            self::R15 => __('Violence & Profanity'),
            self::R18 => __('Adults Only'),
            default => parent::getDescription((int) $value),
        };
    }

    /**
     * The short names keyed by value, up to the given rating.
     *
     * @param int $maxValue
     * @return array
     */
    public static function names(int $maxValue = self::R18): array
    {
        return collect(self::getValues())
            ->filter(fn (int $value) => $value <= $maxValue)
            ->mapWithKeys(fn (int $value) => [$value => self::getName($value)])
            ->all();
    }

    /**
     * The short name and description of the rating.
     *
     * @param string $separator
     * @return string
     */
    public function fullName(string $separator = ' - '): string
    {
        return $this->name . $separator . $this->description;
    }

    /**
     * The rating as the search engine stores it.
     *
     * @return array
     */
    public function toSearchableArray(): array
    {
        return [
            'id' => $this->value,
            'name' => $this->name,
            'description' => $this->description,
            'weight' => $this->value,
        ];
    }
}
