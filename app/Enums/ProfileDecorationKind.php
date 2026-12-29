<?php declare(strict_types=1);

namespace App\Enums;

use BenSampo\Enum\Enum;

/**
 * @method static ProfileDecorationKind ProfileImage()
 * @method static ProfileDecorationKind Banner()
 */
final class ProfileDecorationKind extends Enum
{
    const int ProfileImage = 0;
    const int Banner = 1;
}
