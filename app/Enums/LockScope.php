<?php declare(strict_types=1);

namespace App\Enums;

use BenSampo\Enum\FlaggedEnum;

/**
 * @method static LockScope Importers()
 * @method static LockScope Contributors()
 */
final class LockScope extends FlaggedEnum
{
    const int Importers    = 1 << 0;
    const int Contributors = 1 << 1;

    /**
     * Transform the stored value into lock flags.
     *
     * @param mixed $value
     *
     * @return int
     */
    public static function parseDatabase(mixed $value): int
    {
        return (int) $value;
    }
}
