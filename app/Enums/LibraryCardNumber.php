<?php

namespace App\Enums;

use BenSampo\Enum\Enum;

/**
 * @method static LibraryCardNumber Days()
 * @method static LibraryCardNumber Progress()
 * @method static LibraryCardNumber MeanScore()
 * @method static LibraryCardNumber Favorites()
 * @method static LibraryCardNumber Completed()
 * @method static LibraryCardNumber InProgress()
 * @method static LibraryCardNumber Planning()
 * @method static LibraryCardNumber OnHold()
 * @method static LibraryCardNumber Dropped()
 * @method static LibraryCardNumber Interested()
 */
final class LibraryCardNumber extends Enum
{
    const int Days = 0;
    const int Progress = 1;
    const int MeanScore = 2;
    const int Favorites = 3;
    const int Completed = 4;
    const int InProgress = 5;
    const int Planning = 6;
    const int OnHold = 7;
    const int Dropped = 8;
    const int Interested = 9;

    /**
     * Returns the numbers a card can show.
     *
     * @param int      $kind
     * @param int|null $status
     *
     * @return int[]
     */
    public static function available(int $kind, ?int $status): array
    {
        $numbers = $kind === UserLibraryKind::Game
            ? [self::Days, self::MeanScore, self::Favorites]
            : [self::Days, self::Progress, self::MeanScore, self::Favorites];

        return $status === null
            ? [...$numbers, self::Completed, self::InProgress, self::Planning, self::OnHold, self::Dropped, self::Interested]
            : $numbers;
    }

    /**
     * Returns the library status the number counts.
     *
     * @return int|null
     */
    public function status(): ?int
    {
        return match ($this->value) {
            self::Completed => UserLibraryStatus::Completed,
            self::InProgress => UserLibraryStatus::InProgress,
            self::Planning => UserLibraryStatus::Planning,
            self::OnHold => UserLibraryStatus::OnHold,
            self::Dropped => UserLibraryStatus::Dropped,
            self::Interested => UserLibraryStatus::Interested,
            default => null,
        };
    }

    /**
     * Returns the label of the number.
     *
     * @param int $kind
     *
     * @return string
     */
    public function label(int $kind): string
    {
        return match ($this->value) {
            self::Days => __('Days'),
            self::Progress => in_array($kind, [UserLibraryKind::Manga, UserLibraryKind::Novel], true) ? __('Chapters') : __('Episodes'),
            self::MeanScore => __('Mean Score'),
            self::Favorites => __('Favorites'),
            default => __(UserLibraryStatus::getKindDescription($kind, $this->status())),
        };
    }
}
