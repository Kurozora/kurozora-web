<?php declare(strict_types=1);

namespace App\Enums;

use BenSampo\Enum\Enum;
use BenSampo\Enum\Exceptions\InvalidEnumKeyException;
use BenSampo\Enum\Exceptions\InvalidEnumMemberException;

/**
 * @method static UserLibraryStatus InProgress()
 * @method static UserLibraryStatus Planning()
 * @method static UserLibraryStatus Completed()
 * @method static UserLibraryStatus OnHold()
 * @method static UserLibraryStatus Dropped()
 * @method static UserLibraryStatus Interested()
 * @method static UserLibraryStatus Ignored()
 */
final class UserLibraryStatus extends Enum
{
    const int InProgress = 0;
    const int Planning = 2;
    const int Completed = 3;
    const int OnHold = 4;
    const int Dropped = 1;
    const int Interested = 6;
    const int Ignored = 5;

    /**
     * Make an enum instance from a given key.
     *
     * @throws InvalidEnumKeyException
     * @throws InvalidEnumMemberException
     */
    public static function fromKey(string $key): static
    {
        if (strtolower($key) == 'watching' || strtolower($key) == 'reading' || strtolower($key) == 'playing') {
            return UserLibraryStatus::InProgress();
        }

        if (UserLibraryStatus::hasKey($key)) {
            $enumValue = UserLibraryStatus::getValue($key);

            return new UserLibraryStatus($enumValue);
        }

        throw new InvalidEnumKeyException($key, UserLibraryStatus::class);
    }

    /**
     * Make an enum instance from a given URL slug.
     *
     * @param string|null $slug
     *
     * @return static|null
     */
    public static function fromSlug(?string $slug): ?static
    {
        $key = str($slug ?? '')
            ->title()
            ->replace('-', '')
            ->toString();

        return self::hasKey($key) ? self::fromKey($key) : null;
    }

    /**
     * Check that the enum contains a specific key.
     */
    public static function hasKey(string $key): bool
    {
        if (strtolower($key) == 'watching' || strtolower($key) == 'reading' || strtolower($key) == 'playing') {
            return true;
        }

        return in_array($key, UserLibraryStatus::getKeys(), true);
    }

    /**
     * Returns the description of the status for a library kind.
     *
     * @param int $kind
     * @param int $value
     *
     * @return string
     */
    public static function getKindDescription(int $kind, int $value): string
    {
        return match ($kind) {
            UserLibraryKind::Manga, UserLibraryKind::Novel => self::getMangaDescription($value),
            UserLibraryKind::Game => self::getGameDescription($value),
            default => self::getAnimeDescription($value),
        };
    }

    /**
     * Returns the color of the status in charts.
     *
     * @param int $value
     *
     * @return string
     */
    public static function colorValue(int $value): string
    {
        return match ($value) {
            self::InProgress => '#41c463',
            self::Completed => '#4b9bff',
            self::Planning => '#a78bfa',
            self::OnHold => '#f5b83d',
            self::Dropped => '#f0646c',
            self::Interested => '#3cc4d9',
            default => '#8e8e93',
        };
    }

    /**
     * The titles of the statuses in the library of a kind.
     *
     * @param int $kind
     *
     * @return array
     */
    public static function titles(int $kind): array
    {
        return match ($kind) {
            UserLibraryKind::Manga, UserLibraryKind::Novel => self::asMangaSelectArray(),
            UserLibraryKind::Game => self::asGameSelectArray(),
            default => self::asAnimeSelectArray(),
        };
    }

    /**
     * The name of the status's symbol in the library of a kind.
     *
     * @param int $kind
     * @param int $value
     *
     * @return string
     */
    public static function symbol(int $kind, int $value): string
    {
        return match ($value) {
            self::InProgress => match ($kind) {
                UserLibraryKind::Manga, UserLibraryKind::Novel => 'book_fill',
                UserLibraryKind::Game => 'gamecontroller_fill',
                default => 'play_fill',
            },
            self::Planning => 'clock',
            self::Completed => 'checkmark',
            self::OnHold => 'pause_fill',
            self::Dropped => 'xmark',
            self::Interested => 'star_fill',
            default => 'nosign',
        };
    }

    /**
     * Whether a title placed in this status is reminded without being asked.
     *
     * @param int|string $value
     *
     * @return bool
     */
    public static function enablesRemindersByDefault(mixed $value): bool
    {
        return match ((int) $value) {
            self::Dropped, self::Ignored => false,
            default => true,
        };
    }

    /**
     * Returns the description of the status
     *
     * @param int|string $value
     *
     * @return string
     */
    public static function getAnimeDescription(mixed $value): string
    {
        return match ((int) $value) {
            self::InProgress => 'Watching',
            self::OnHold => 'On-Hold',
            default => parent::getDescription((int) $value),
        };
    }

    /**
     * Returns the description of the status
     *
     * @param int|string $value
     *
     * @return string
     */
    public static function getGameDescription(mixed $value): string
    {
        return match ((int) $value) {
            self::InProgress => 'Playing',
            self::OnHold => 'On-Hold',
            default => parent::getDescription((int) $value),
        };
    }

    /**
     * Returns the description of the status
     *
     * @param int|string $value
     *
     * @return string
     */
    public static function getMangaDescription(mixed $value): string
    {
        return match ((int) $value) {
            self::InProgress => 'Reading',
            self::OnHold => 'On-Hold',
            default => parent::getDescription((int) $value),
        };
    }

    /**
     * Get the enum as an array formatted for a select.
     *
     * @return array<array-key, string>
     */
    public static function asAnimeSelectArray(): array
    {
        $array = UserLibraryStatus::asArray();
        $selectArray = [];

        foreach ($array as $value) {
            $selectArray[$value] = UserLibraryStatus::getAnimeDescription($value);
        }

        return $selectArray;
    }

    /**
     * Get the enum as an array formatted for a select.
     *
     * @return array<array-key, string>
     */
    public static function asGameSelectArray(): array
    {
        $array = UserLibraryStatus::asArray();
        $selectArray = [];

        foreach ($array as $value) {
            $selectArray[$value] = UserLibraryStatus::getGameDescription($value);
        }

        return $selectArray;
    }

    /**
     * Get the enum as an array formatted for a select.
     *
     * @return array<array-key, string>
     */
    public static function asMangaSelectArray(): array
    {
        $array = UserLibraryStatus::asArray();
        $selectArray = [];

        foreach ($array as $value) {
            $selectArray[$value] = UserLibraryStatus::getMangaDescription($value);
        }

        return $selectArray;
    }
}
