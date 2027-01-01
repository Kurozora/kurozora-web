<?php declare(strict_types=1);

namespace App\Enums;

use BenSampo\Enum\Enum;

/**
 * @method static StickerEffect Original()
 * @method static StickerEffect Outline()
 * @method static StickerEffect Manga()
 * @method static StickerEffect Puffy()
 * @method static StickerEffect Shiny()
 */
final class StickerEffect extends Enum
{
    const int Original = 0;
    const int Outline = 1;
    const int Manga = 2;
    const int Puffy = 3;
    const int Shiny = 4;

    /**
     * Returns the effect with the given name.
     *
     * @param string $name
     *
     * @return StickerEffect|null
     */
    public static function named(string $name): ?StickerEffect
    {
        $key = ucfirst($name);

        return static::hasKey($key) ? static::fromKey($key) : null;
    }

    /**
     * Returns the names of the effects as clients write them.
     *
     * @return array
     */
    public static function names(): array
    {
        return array_map(lcfirst(...), static::getKeys());
    }

    /**
     * Returns the name of the effect as clients write it.
     *
     * @return string
     */
    public function name(): string
    {
        return lcfirst($this->key);
    }

    /**
     * Returns the localized name of the effect.
     *
     * @return string
     */
    public function title(): string
    {
        return match ($this->value) {
            self::Outline => __('Outline'),
            self::Manga => __('Manga'),
            self::Puffy => __('Puffy'),
            self::Shiny => __('Shiny'),
            default => __('Original'),
        };
    }

    /**
     * Whether a sticker with the effect fits in a line of text.
     *
     * @return bool
     */
    public function isInline(): bool
    {
        return !in_array($this->value, [self::Puffy, self::Shiny], true);
    }
}
