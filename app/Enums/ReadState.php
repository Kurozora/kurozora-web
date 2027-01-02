<?php declare(strict_types=1);

namespace App\Enums;

use BenSampo\Enum\Enum;

/**
 * @method static ReadState Reading()
 * @method static ReadState Paused()
 * @method static ReadState Completed()
 */
final class ReadState extends Enum
{
    const int Reading = 0;
    const int Paused = 1;
    const int Completed = 2;
}
