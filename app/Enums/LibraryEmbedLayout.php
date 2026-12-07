<?php declare(strict_types=1);

namespace App\Enums;

use BenSampo\Enum\Enum;

/**
 * @method static LibraryEmbedLayout Row()
 * @method static LibraryEmbedLayout Vertical()
 * @method static LibraryEmbedLayout Grid()
 */
final class LibraryEmbedLayout extends Enum
{
    const int Row = 0;
    const int Vertical = 1;
    const int Grid = 2;
}
