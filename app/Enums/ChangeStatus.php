<?php declare(strict_types=1);

namespace App\Enums;

use BenSampo\Enum\Enum;

/**
 * @method static ChangeStatus Pending()
 * @method static ChangeStatus Applied()
 * @method static ChangeStatus Rejected()
 * @method static ChangeStatus Withdrawn()
 * @method static ChangeStatus Expired()
 * @method static ChangeStatus Superseded()
 */
final class ChangeStatus extends Enum
{
    const int Pending    = 0;
    const int Applied    = 1;
    const int Rejected   = 2;
    const int Withdrawn  = 3;
    const int Expired    = 4;
    const int Superseded = 5;
}
