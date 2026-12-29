<?php

namespace App\Enums;

use App\Models\User;
use BenSampo\Enum\Enum;

/**
 * @method static InCommonSection Loved()
 * @method static InCommonSection Disagreements()
 * @method static InCommonSection Discoveries()
 * @method static InCommonSection Titles()
 */
final class InCommonSection extends Enum
{
    const int Loved = 0;
    const int Disagreements = 1;
    const int Discoveries = 2;
    const int Titles = 3;

    /**
     * Returns the section with the given name in links.
     *
     * @param string $slug
     *
     * @return static
     */
    public static function fromSlug(string $slug): static
    {
        return self::fromKey(ucfirst($slug));
    }

    /**
     * Returns the name of the section in links.
     *
     * @return string
     */
    public function slug(): string
    {
        return strtolower($this->key);
    }

    /**
     * Returns the title of the section.
     *
     * @param User $user
     *
     * @return string
     */
    public function title(User $user): string
    {
        return match ($this->value) {
            self::Loved => __('You Both Love'),
            self::Disagreements => __('Where You Disagree'),
            self::Discoveries => __(':x Loves, New to You', ['x' => $user->username]),
            self::Titles => __('All Titles in Common'),
        };
    }

    /**
     * Returns the title of the section's tab.
     *
     * @return string
     */
    public function tabTitle(): string
    {
        return match ($this->value) {
            self::Loved => __('You Both Love'),
            self::Disagreements => __('You Disagree'),
            self::Discoveries => __('New to You'),
            self::Titles => __('All'),
        };
    }

    /**
     * Returns the sections in the order of their tabs.
     *
     * @return static[]
     */
    public static function tabs(): array
    {
        return [self::Titles(), self::Loved(), self::Disagreements(), self::Discoveries()];
    }
}
