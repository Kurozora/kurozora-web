<?php declare(strict_types=1);

namespace App\Enums;

use BenSampo\Enum\Enum;

/**
 * @method static ImportRunStatus Running()
 * @method static ImportRunStatus Finished()
 * @method static ImportRunStatus Failed()
 * @method static ImportRunStatus Undone()
 */
final class ImportRunStatus extends Enum
{
    const int Running  = 0;
    const int Finished = 1;
    const int Failed   = 2;
    const int Undone   = 3;
}
