<?php declare(strict_types=1);

namespace App\Enums;

use BenSampo\Enum\FlaggedEnum;

/**
 * @method static UserRole Moderator()
 * @method static UserRole Editor()
 * @method static UserRole Admin()
 * @method static UserRole SuperAdmin()
 */
final class UserRole extends FlaggedEnum
{
    const int Moderator  = 1 << 0;
    const int Editor     = 1 << 1;
    const int Admin      = 1 << 2;
    const int SuperAdmin = 1 << 3;

    /**
     * Transform the stored value into role flags.
     *
     * @param mixed $value
     *
     * @return int
     */
    public static function parseDatabase(mixed $value): int
    {
        return (int) $value;
    }

    /**
     * The role identifier the apps read from the API.
     *
     * @return int|null
     */
    public function apiRoleID(): ?int
    {
        return match (true) {
            $this->hasFlag(self::SuperAdmin) => 1,
            $this->hasFlag(self::Admin) => 2,
            $this->hasFlag(self::Moderator) => 3,
            $this->hasFlag(self::Editor) => 4,
            default => null,
        };
    }
}
