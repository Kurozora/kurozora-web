<?php declare(strict_types=1);

namespace App\Enums;

use BenSampo\Enum\Enum;

/**
 * @method static SegmentSkipMode Off()
 * @method static SegmentSkipMode Button()
 * @method static SegmentSkipMode Automatic()
 */
final class SegmentSkipMode extends Enum
{
    const int Off = 0;
    const int Button = 1;
    const int Automatic = 2;
}
