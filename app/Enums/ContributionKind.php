<?php declare(strict_types=1);

namespace App\Enums;

use BenSampo\Enum\Enum;

/**
 * @method static ContributionKind Create()
 * @method static ContributionKind Update()
 * @method static ContributionKind Delete()
 * @method static ContributionKind Restore()
 * @method static ContributionKind Merge()
 * @method static ContributionKind Revert()
 */
final class ContributionKind extends Enum
{
    const int Create  = 0;
    const int Update  = 1;
    const int Delete  = 2;
    const int Restore = 3;
    const int Merge   = 4;
    const int Revert  = 5;
}
