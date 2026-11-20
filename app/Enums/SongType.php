<?php declare(strict_types=1);

namespace App\Enums;

use BenSampo\Enum\Enum;

/**
 * @method static SongType Opening()
 * @method static SongType Ending()
 * @method static SongType Background()
 */
final class SongType extends Enum
{
    const int Opening       = 0;
    const int Ending        = 1;
    const int Background    = 2;

    /**
     * Return the abbreviated string for the SongType type.
     *
     * @return string
     */
    public function abbreviated(): string
    {
        return match ($this->value) {
            SongType::Ending => 'ED',
            SongType::Background => 'BG',
            default => 'OP'
        };
    }
}
