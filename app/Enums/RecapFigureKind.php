<?php declare(strict_types=1);

namespace App\Enums;

use BenSampo\Enum\Enum;

/**
 * The set of available figure kinds on Re:CAP cards.
 *
 * @method static RecapFigureKind Wall()
 * @method static RecapFigureKind Months()
 * @method static RecapFigureKind Blocks()
 * @method static RecapFigureKind Crowd()
 * @method static RecapFigureKind Clock()
 * @method static RecapFigureKind Frames()
 * @method static RecapFigureKind Portrait()
 * @method static RecapFigureKind Pair()
 * @method static RecapFigureKind Medals()
 */
final class RecapFigureKind extends Enum
{
    const int Wall = 0;
    const int Months = 1;
    const int Blocks = 2;
    const int Crowd = 3;
    const int Clock = 4;
    const int Frames = 5;
    const int Portrait = 6;
    const int Pair = 7;
    const int Medals = 8;
}
