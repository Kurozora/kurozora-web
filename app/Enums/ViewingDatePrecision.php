<?php declare(strict_types=1);

namespace App\Enums;

use BenSampo\Enum\Enum;

/**
 * @method static ViewingDatePrecision Exact()
 * @method static ViewingDatePrecision Day()
 * @method static ViewingDatePrecision Unknown()
 */
final class ViewingDatePrecision extends Enum
{
    const int Exact = 0;
    const int Day = 1;
    const int Unknown = 2;
}
