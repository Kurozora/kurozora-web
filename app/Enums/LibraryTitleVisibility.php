<?php declare(strict_types=1);

namespace App\Enums;

use BenSampo\Enum\Enum;

/**
 * @method static LibraryTitleVisibility Always()
 * @method static LibraryTitleVisibility Hidden()
 * @method static LibraryTitleVisibility Smart()
 */
final class LibraryTitleVisibility extends Enum
{
    const int Always = 0;
    const int Hidden = 1;
    const int Smart = 2;

    /**
     * The localized name of the option.
     *
     * @return string
     */
    public function label(): string
    {
        return match ($this->value) {
            self::Hidden => __('Hide Title'),
            self::Smart => __('Smart'),
            default => __('Always Show Title'),
        };
    }

    /**
     * The localized explanation of the option.
     *
     * @return string|null
     */
    public function subtitle(): ?string
    {
        return match ($this->value) {
            self::Smart => __('Shows title only when poster art isn’t available'),
            default => null,
        };
    }

    /**
     * The name of the option's symbol.
     *
     * @return string
     */
    public function symbol(): string
    {
        return match ($this->value) {
            self::Hidden => 'photo',
            self::Smart => 'sparkles',
            default => 'text_below_photo',
        };
    }

    /**
     * Whether the title of an item shows.
     *
     * @param bool $hasPoster
     *
     * @return bool
     */
    public function showsTitle(bool $hasPoster): bool
    {
        return match ($this->value) {
            self::Hidden => false,
            self::Smart => !$hasPoster,
            default => true,
        };
    }
}
