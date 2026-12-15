<?php declare(strict_types=1);

namespace App\Enums;

use BenSampo\Enum\Enum;

/**
 * @method static TitleDeletionReason Duplicate()
 * @method static TitleDeletionReason Other()
 *
 * @template TValue
 */
final class TitleDeletionReason extends Enum
{
    const int Duplicate = 1;
    const int Other = 2;

    /**
     * Get the localized description of a value.
     *
     * @param TValue $value
     *
     * @return string|null
     */
    protected static function getLocalizedDescription(mixed $value): ?string
    {
        return match ($value) {
            self::Duplicate => __('Duplicate'),
            self::Other => __('Other'),
            default => parent::getLocalizedDescription($value),
        };
    }
}
