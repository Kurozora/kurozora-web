<?php declare(strict_types=1);

namespace App\Enums;

use BenSampo\Enum\Enum;

/**
 * @method static ContributionStatus Pending()
 * @method static ContributionStatus Applied()
 * @method static ContributionStatus PartlyApplied()
 * @method static ContributionStatus Rejected()
 * @method static ContributionStatus Withdrawn()
 * @method static ContributionStatus Expired()
 */
final class ContributionStatus extends Enum
{
    const int Pending       = 0;
    const int Applied       = 1;
    const int PartlyApplied = 2;
    const int Rejected      = 3;
    const int Withdrawn     = 4;
    const int Expired       = 5;
}
