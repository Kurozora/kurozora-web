<?php declare(strict_types=1);

namespace App\Enums;

use BenSampo\Enum\Enum;

/**
 * @method static LibraryEmbedAppearance Default()
 * @method static LibraryEmbedAppearance Automatic()
 * @method static LibraryEmbedAppearance Light()
 * @method static LibraryEmbedAppearance Dark()
 */
final class LibraryEmbedAppearance extends Enum
{
    const int Default = 3;
    const int Automatic = 0;
    const int Light = 1;
    const int Dark = 2;
}
