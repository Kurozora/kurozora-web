<?php declare(strict_types=1);

namespace App\Enums;

use BenSampo\Enum\Enum;

/**
 * @method static ViewingSource Unknown()
 * @method static ViewingSource Manual()
 * @method static ViewingSource Scrobble()
 * @method static ViewingSource Import()
 */
final class ViewingSource extends Enum
{
    const int Unknown = 0;
    const int Manual = 1;
    const int Scrobble = 2;
    const int Import = 3;
}
