<?php declare(strict_types=1);

namespace App\Enums;

use BenSampo\Enum\Enum;

/**
 * @method static ThemeSlot LIGHT()
 * @method static ThemeSlot DARK()
 * @method static ThemeSlot DAWN()
 * @method static ThemeSlot MORNING()
 * @method static ThemeSlot MIDDAY()
 * @method static ThemeSlot AFTERNOON()
 * @method static ThemeSlot GOLDEN_HOUR()
 * @method static ThemeSlot DUSK()
 * @method static ThemeSlot NIGHT()
 */
final class ThemeSlot extends Enum
{
    const string LIGHT = 'light';
    const string DARK = 'dark';
    const string DAWN = 'dawn';
    const string MORNING = 'morning';
    const string MIDDAY = 'midday';
    const string AFTERNOON = 'afternoon';
    const string GOLDEN_HOUR = 'goldenHour';
    const string DUSK = 'dusk';
    const string NIGHT = 'night';

    /**
     * Get the stages Dynamic changes through.
     *
     * @return ThemeSlot[]
     */
    public static function dynamicCases(): array
    {
        return [
            self::DAWN(),
            self::MORNING(),
            self::MIDDAY(),
            self::AFTERNOON(),
            self::GOLDEN_HOUR(),
            self::DUSK(),
            self::NIGHT(),
        ];
    }

    /**
     * Get the localized name of the slot.
     *
     * @return string
     */
    public function stringValue(): string
    {
        return match ($this->value) {
            self::LIGHT => __('Light'),
            self::DARK => __('Dark'),
            self::DAWN => __('Dawn'),
            self::MORNING => __('Morning'),
            self::MIDDAY => __('Midday'),
            self::AFTERNOON => __('Afternoon'),
            self::GOLDEN_HOUR => __('Golden Hour'),
            self::DUSK => __('Dusk'),
            default => __('Night'),
        };
    }

    /**
     * Get the theme the slot uses until another one is picked.
     *
     * @return KTheme
     */
    public function defaultTheme(): KTheme
    {
        return match ($this->value) {
            self::DAWN => KTheme::SAKURA(),
            self::MORNING => KTheme::SKY(),
            self::AFTERNOON => KTheme::GRASS(),
            self::GOLDEN_HOUR => KTheme::STRAW(),
            self::DUSK => KTheme::KUROZORA(),
            self::DARK, self::NIGHT => KTheme::NIGHT(),
            default => KTheme::DAY(),
        };
    }
}
