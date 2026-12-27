<?php declare(strict_types=1);

namespace App\Enums;

use BenSampo\Enum\Enum;

/**
 * @method static FeedMessageAudience Everyone()
 * @method static FeedMessageAudience Followers()
 */
final class FeedMessageAudience extends Enum
{
    const int Everyone  = 0;
    const int Followers = 1;

    /**
     * Returns the localized name of the audience.
     *
     * @return string
     */
    public function title(): string
    {
        return match ($this->value) {
            self::Followers => __('Followers'),
            default => __('Everyone'),
        };
    }

    /**
     * Returns the localized explanation of the audience.
     *
     * @return string
     */
    public function summary(): string
    {
        return match ($this->value) {
            self::Followers => __('Only people who follow you can see this post.'),
            default => __('Anyone can see this post.'),
        };
    }

    /**
     * Returns the name of the audience's symbol.
     *
     * @return string
     */
    public function symbol(): string
    {
        return match ($this->value) {
            self::Followers => 'person_fill',
            default => 'globe',
        };
    }
}
