<?php declare(strict_types=1);

namespace App\Enums;

use BenSampo\Enum\Enum;

/**
 * @method static EmojiPackType Free()
 * @method static EmojiPackType Purchasable()
 * @method static EmojiPackType Unlockable()
 */
final class EmojiPackType extends Enum
{
    const int Free        = 1;
    const int Purchasable = 2;
    const int Unlockable  = 3;
}
