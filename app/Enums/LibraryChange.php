<?php declare(strict_types=1);

namespace App\Enums;

use BenSampo\Enum\Enum;

/**
 * @method static LibraryChange Status()
 * @method static LibraryChange Removal()
 * @method static LibraryChange Favorite()
 * @method static LibraryChange Reminder()
 * @method static LibraryChange Visibility()
 * @method static LibraryChange Rating()
 */
final class LibraryChange extends Enum
{
    const int Status = 0;
    const int Removal = 1;
    const int Favorite = 2;
    const int Reminder = 3;
    const int Visibility = 4;
    const int Rating = 5;
}
