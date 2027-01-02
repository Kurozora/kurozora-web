<?php declare(strict_types=1);

namespace App\Enums;

use BenSampo\Enum\Enum;

/**
 * @method static UserLibraryProgressUnit Chapter()
 * @method static UserLibraryProgressUnit Volume()
 */
final class UserLibraryProgressUnit extends Enum
{
    const int Chapter = 0;
    const int Volume = 1;
}
