<?php declare(strict_types=1);

namespace App\Enums;

use BenSampo\Enum\Enum;

/**
 * @method static ContributionRisk Low()
 * @method static ContributionRisk Medium()
 * @method static ContributionRisk High()
 */
final class ContributionRisk extends Enum
{
    const int Low    = 1;
    const int Medium = 2;
    const int High   = 3;
}
