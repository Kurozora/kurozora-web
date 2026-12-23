<?php declare(strict_types=1);

namespace App\Enums;

use BenSampo\Enum\Enum;

/**
 * @method static ReactionType Heart()
 * @method static ReactionType Helpful()
 * @method static ReactionType Unhelpful()
 */
final class ReactionType extends Enum
{
    const int Heart     = 1;
    const int Helpful   = 2;
    const int Unhelpful = 3;
}
