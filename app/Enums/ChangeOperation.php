<?php declare(strict_types=1);

namespace App\Enums;

use BenSampo\Enum\Enum;

/**
 * @method static ChangeOperation Set()
 * @method static ChangeOperation Add()
 * @method static ChangeOperation Remove()
 */
final class ChangeOperation extends Enum
{
    const int Set    = 0;
    const int Add    = 1;
    const int Remove = 2;
}
