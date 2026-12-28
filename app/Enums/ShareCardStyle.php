<?php declare(strict_types=1);

namespace App\Enums;

use BenSampo\Enum\Enum;

/**
 * @method static ShareCardStyle Matte()
 * @method static ShareCardStyle FullArt()
 * @method static ShareCardStyle Foil()
 */
final class ShareCardStyle extends Enum
{
    const int Matte = 0;
    const int FullArt = 1;
    const int Foil = 2;
}
