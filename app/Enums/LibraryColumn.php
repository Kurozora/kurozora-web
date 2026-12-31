<?php declare(strict_types=1);

namespace App\Enums;

use BenSampo\Enum\Enum;

/**
 * @method static LibraryColumn Title()
 * @method static LibraryColumn Type()
 * @method static LibraryColumn Status()
 * @method static LibraryColumn Rating()
 * @method static LibraryColumn Favorite()
 * @method static LibraryColumn Reminder()
 * @method static LibraryColumn Visibility()
 * @method static LibraryColumn Pin()
 * @method static LibraryColumn Genres()
 * @method static LibraryColumn Year()
 * @method static LibraryColumn Studio()
 * @method static LibraryColumn TvRating()
 * @method static LibraryColumn Episodes()
 * @method static LibraryColumn Chapters()
 * @method static LibraryColumn Volumes()
 * @method static LibraryColumn Editions()
 */
final class LibraryColumn extends Enum
{
    const int Title = 0;
    const int Type = 1;
    const int Status = 2;
    const int Rating = 3;
    const int Favorite = 4;
    const int Reminder = 5;
    const int Visibility = 6;
    const int Pin = 15;
    const int Genres = 7;
    const int Year = 8;
    const int Studio = 9;
    const int TvRating = 10;
    const int Episodes = 11;
    const int Chapters = 12;
    const int Volumes = 13;
    const int Editions = 14;

    /**
     * The columns of a library kind in their default order.
     *
     * @param int  $kind
     * @param bool $isOwner
     *
     * @return array
     */
    public static function forKind(int $kind, bool $isOwner): array
    {
        return array_values(array_filter(
            self::getInstances(),
            fn (LibraryColumn $column) => $column->isApplicable($kind) && ($isOwner || !$column->isPrivate())
        ));
    }

    /**
     * Whether the titles of a library kind have a value for the column.
     *
     * @param int $kind
     *
     * @return bool
     */
    public function isApplicable(int $kind): bool
    {
        return match ($this->value) {
            self::Reminder, self::Episodes => in_array($kind, [UserLibraryKind::Anime, UserLibraryKind::LiveAction], true),
            self::Chapters, self::Volumes => in_array($kind, [UserLibraryKind::Manga, UserLibraryKind::Novel], true),
            self::Editions => $kind === UserLibraryKind::Game,
            default => true,
        };
    }

    /**
     * Whether only the owner of the library sees the column.
     *
     * @return bool
     */
    public function isPrivate(): bool
    {
        return in_array($this->value, [self::Reminder, self::Visibility, self::Pin], true);
    }

    /**
     * Whether the value sits beside the poster.
     *
     * @return bool
     */
    public function isBesidePoster(): bool
    {
        return in_array($this->value, [self::Rating, self::Favorite, self::Reminder, self::Visibility, self::Pin], true);
    }

    /**
     * Whether the column is hidden until it's turned on.
     *
     * @return bool
     */
    public function isHiddenByDefault(): bool
    {
        return in_array($this->value, [
            self::Year,
            self::Studio,
            self::TvRating,
            self::Episodes,
            self::Chapters,
            self::Volumes,
            self::Editions,
        ], true);
    }

    /**
     * The width of the column before it's resized.
     *
     * @return int
     */
    public function defaultWidth(): int
    {
        return match ($this->value) {
            self::Title => 280,
            self::Type => 80,
            self::Status => 110,
            self::Rating => 96,
            self::Favorite, self::Reminder, self::Visibility, self::Pin => 52,
            self::Genres => 200,
            self::Year => 72,
            self::Studio => 140,
            default => 88,
        };
    }

    /**
     * The narrowest width the column can be resized to.
     *
     * @param bool $isOwner
     *
     * @return int
     */
    public function minimumWidth(bool $isOwner): int
    {
        return match ($this->value) {
            self::Title => $isOwner ? 240 : 180,
            self::Favorite, self::Reminder, self::Visibility, self::Pin => 48,
            self::Rating => 90,
            self::Genres => 104,
            default => 56,
        };
    }

    /**
     * The localized name of the column.
     *
     * @return string
     */
    public function label(): string
    {
        return match ($this->value) {
            self::Type => __('Type'),
            self::Status => __('Status'),
            self::Rating => __('Rating'),
            self::Favorite => __('Favorite'),
            self::Reminder => __('Reminder'),
            self::Visibility => __('Visibility'),
            self::Pin => __('Pin'),
            self::Genres => __('Genres'),
            self::Year => __('Year'),
            self::Studio => __('Studio'),
            self::TvRating => __('TV Rating'),
            self::Episodes => __('Episodes'),
            self::Chapters => __('Chapters'),
            self::Volumes => __('Volumes'),
            self::Editions => __('Editions'),
            default => __('Title'),
        };
    }

    /**
     * The name of the symbol in the column's header.
     *
     * @return string|null
     */
    public function symbol(): ?string
    {
        return match ($this->value) {
            self::Rating => 'star_fill',
            self::Favorite => 'heart_fill',
            self::Reminder => 'bell_fill',
            self::Visibility => 'eye_fill',
            self::Pin => 'pin_fill',
            default => null,
        };
    }
}
