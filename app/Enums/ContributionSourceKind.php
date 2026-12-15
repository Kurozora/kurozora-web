<?php declare(strict_types=1);

namespace App\Enums;

use BenSampo\Enum\Enum;

/**
 * @method static ContributionSourceKind Official()
 * @method static ContributionSourceKind Reference()
 * @method static ContributionSourceKind Unverified()
 */
final class ContributionSourceKind extends Enum
{
    const int Official   = 0;
    const int Reference  = 1;
    const int Unverified = 2;
}
