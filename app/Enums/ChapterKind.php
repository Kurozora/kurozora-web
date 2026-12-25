<?php declare(strict_types=1);

namespace App\Enums;

use BenSampo\Enum\Enum;

/**
 * The kind of a manga chapter.
 *
 * @method static ChapterKind Regular()
 * @method static ChapterKind Extra()
 * @method static ChapterKind Prologue()
 * @method static ChapterKind Oneshot()
 * @method static ChapterKind Special()
 */
final class ChapterKind extends Enum
{
    // A numbered chapter of the story.
    const int Regular = 0;

    // A bonus chapter, usually without a number.
    const int Extra = 1;

    // A chapter that comes before the first one.
    const int Prologue = 2;

    // The one-shot the series grew from.
    const int Oneshot = 3;

    // A special chapter, such as a crossover or an anniversary story.
    const int Special = 4;

    /**
     * The human-readable label of one of the enum members.
     *
     * @param mixed $value
     *
     * @return string
     */
    public static function getDescription(mixed $value): string
    {
        return match ($value) {
            self::Regular => __('Chapter'),
            self::Extra => __('Extra'),
            self::Prologue => __('Prologue'),
            self::Oneshot => __('One-shot'),
            self::Special => __('Special'),
            default => parent::getDescription($value),
        };
    }
}
