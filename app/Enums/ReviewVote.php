<?php declare(strict_types=1);

namespace App\Enums;

use BenSampo\Enum\Enum;

/**
 * @method static ReviewVote Reject()
 * @method static ReviewVote Approve()
 */
final class ReviewVote extends Enum
{
    const int Reject  = 0;
    const int Approve = 1;
}
