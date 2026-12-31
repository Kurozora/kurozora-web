<?php declare(strict_types=1);

namespace App\Enums;

use BenSampo\Enum\Enum;

/**
 * @method static LibraryLayout Detailed()
 * @method static LibraryLayout Compact()
 * @method static LibraryLayout List()
 * @method static LibraryLayout Table()
 */
final class LibraryLayout extends Enum
{
    const int Detailed = 0;
    const int Compact = 1;
    const int List = 2;
    const int Table = 3;

    /**
     * The layouts in the order the menu lists them.
     *
     * @return array
     */
    public static function menuOrder(): array
    {
        return [
            self::Compact(),
            self::Detailed(),
            self::List(),
            self::Table(),
        ];
    }

    /**
     * The localized name of the layout.
     *
     * @return string
     */
    public function label(): string
    {
        return match ($this->value) {
            self::Compact => __('Compact'),
            self::List => __('List'),
            self::Table => __('Table'),
            default => __('Detailed'),
        };
    }

    /**
     * The name of the layout's symbol.
     *
     * @return string
     */
    public function symbol(): string
    {
        return match ($this->value) {
            self::Compact => 'rectangle_grid_3x2_fill',
            self::List => 'rectangle_grid_1x2_fill',
            self::Table => 'tablecells_fill',
            default => 'rectangle_fill_on_rectangle_fill',
        };
    }
}
