<?php declare(strict_types=1);

namespace App\Enums;

use BenSampo\Enum\Enum;

/**
 * @method static ReportResolution Dismissed()
 * @method static ReportResolution Removed()
 *
 * @template TValue
 */
final class ReportResolution extends Enum
{
    const int Dismissed = 0;
    const int Removed = 1;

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
            self::Dismissed => __('Dismissed'),
            self::Removed => __('Removed'),
            default => parent::getLocalizedDescription($value),
        };
    }
}
