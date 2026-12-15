<?php declare(strict_types=1);

namespace App\Enums;

use BenSampo\Enum\Enum;

/**
 * @method static ContributionFieldLocation Column()
 * @method static ContributionFieldLocation Translation()
 * @method static ContributionFieldLocation Relation()
 * @method static ContributionFieldLocation MediaOrder()
 */
final class ContributionFieldLocation extends Enum
{
    const int Column      = 0;
    const int Translation = 1;
    const int Relation    = 2;
    const int MediaOrder  = 3;
}
