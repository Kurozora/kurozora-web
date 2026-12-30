<?php declare(strict_types=1);

namespace App\Enums;

use BenSampo\Enum\Enum;

/**
 * @method static PollKind Words()
 * @method static PollKind Pair()
 * @method static PollKind Songs()
 * @method static PollKind Titles()
 * @method static PollKind Faces()
 * @method static PollKind Mixed()
 * @method static PollKind YesOrNo()
 * @method static PollKind WordPair()
 * @method static PollKind Emoji()
 * @method static PollKind Short()
 */
final class PollKind extends Enum
{
    const int Words    = 0;
    const int Pair     = 1;
    const int Songs    = 2;
    const int Titles   = 3;
    const int Faces    = 4;
    const int Mixed    = 5;
    const int YesOrNo  = 6;
    const int WordPair = 7;
    const int Emoji    = 8;
    const int Short    = 9;

    /**
     * Returns the localized line above the question.
     *
     * @return string
     */
    public function title(): string
    {
        return match ($this->value) {
            self::Pair, self::WordPair => __('This or That'),
            self::YesOrNo => __('Yes or No'),
            self::Songs => __('Pick a Song'),
            self::Titles => __('Pick a Title'),
            self::Emoji => __('Pick an Emoji'),
            self::Faces, self::Mixed, self::Short => __('Pick One'),
            default => __('Poll'),
        };
    }

    /**
     * Whether the card is split between two options.
     *
     * @return bool
     */
    public function isSplit(): bool
    {
        return $this->in([self::Pair, self::YesOrNo, self::WordPair]);
    }
}