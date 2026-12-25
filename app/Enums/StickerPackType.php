<?php declare(strict_types=1);

namespace App\Enums;

use BenSampo\Enum\Enum;

/**
 * @method static StickerPackType Free()
 * @method static StickerPackType Purchasable()
 * @method static StickerPackType Unlockable()
 */
final class StickerPackType extends Enum
{
    const int Free        = 1;
    const int Purchasable = 2;
    const int Unlockable  = 3;
}
