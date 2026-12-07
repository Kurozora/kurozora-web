<?php declare(strict_types=1);

namespace App\Enums;

use BenSampo\Enum\Enum;

/**
 * @method static LibraryCellStyle Detailed()
 * @method static LibraryCellStyle Compact()
 * @method static LibraryCellStyle List()
 */
final class LibraryCellStyle extends Enum
{
    const int Detailed = 0;
    const int Compact = 1;
    const int List = 2;
}
