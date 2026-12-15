<?php declare(strict_types=1);

namespace App\Enums;

use BenSampo\Enum\Enum;

/**
 * @method static ContributionReviewOutcome Approved()
 * @method static ContributionReviewOutcome Rejected()
 * @method static ContributionReviewOutcome Expired()
 * @method static ContributionReviewOutcome Reverted()
 */
final class ContributionReviewOutcome extends Enum
{
    const int Approved = 0;
    const int Rejected = 1;
    const int Expired  = 2;
    const int Reverted = 3;
}
