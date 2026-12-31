<?php declare(strict_types=1);

namespace App\Enums;

use BenSampo\Enum\Enum;

/**
 * @method static LibraryViewMode Pages()
 * @method static LibraryViewMode SingleList()
 */
final class LibraryViewMode extends Enum
{
    const int Pages = 0;
    const int SingleList = 1;

    /**
     * The localized name of the view mode.
     *
     * @return string
     */
    public function label(): string
    {
        return match ($this->value) {
            self::SingleList => __('Single List'),
            default => __('Pages (View)'),
        };
    }

    /**
     * The name of the view mode's symbol.
     *
     * @return string
     */
    public function symbol(): string
    {
        return match ($this->value) {
            self::SingleList => 'list_bullet_indent',
            default => 'square_split_2x1',
        };
    }
}
