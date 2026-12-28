<?php

namespace App\Support;

use App\Models\Media;

class ShareCardPalette
{
    /**
     * The highest luminance of the color that fills the card.
     *
     * @var float
     */
    const float MAXIMUM_BASE_LUMINANCE = 0.07;

    /**
     * The highest luminance of the colors that glow over it.
     *
     * @var float
     */
    const float MAXIMUM_ACCENT_LUMINANCE = 0.2;

    /**
     * The lowest saturation of a color that isn't nearly gray.
     *
     * @var float
     */
    const float MINIMUM_SATURATION = 0.12;

    /**
     * The lowest average weight of a hue worth using.
     *
     * @var float
     */
    const float MINIMUM_COLORFULNESS = 0.004;

    /**
     * The color that fills the card.
     *
     * @var string
     */
    public readonly string $base;

    /**
     * The four colors that glow over the base color.
     *
     * @var string[]
     */
    public readonly array $accents;

    /**
     * Create a new palette.
     *
     * @param string   $base
     * @param string[] $accents
     */
    private function __construct(string $base, array $accents)
    {
        $this->base = self::darkened($base, self::MAXIMUM_BASE_LUMINANCE);
        $this->accents = array_map(
            fn (int $index) => self::darkened($accents[$index % count($accents)], self::MAXIMUM_ACCENT_LUMINANCE),
            range(0, 3)
        );
    }

    /**
     * The palette of pages without colors.
     *
     * @return ShareCardPalette
     */
    public static function standard(): ShareCardPalette
    {
        return new self('#363B4F', ['#6B61AD', '#4D73A8', '#8C5C94', '#454F7A']);
    }

    /**
     * Returns the palette of an image.
     *
     * @param Media|null $media
     *
     * @return ShareCardPalette|null
     */
    public static function media(?Media $media): ?ShareCardPalette
    {
        $colors = array_values(array_filter(array_map(
            fn (string $property) => $media?->getCustomProperty($property),
            ['background_color', 'text_color_1', 'text_color_2', 'text_color_3', 'text_color_4']
        ), fn (mixed $color) => is_string($color) && preg_match('/^#[0-9a-f]{6}/i', $color) === 1));

        return self::artwork($colors);
    }

    /**
     * Returns a vivid palette of the background and text colors of an artwork.
     *
     * @param string[] $colors
     *
     * @return ShareCardPalette|null
     */
    public static function artwork(array $colors): ?ShareCardPalette
    {
        if (count($colors) < 2) {
            return null;
        }

        $background = array_shift($colors);

        // A nearly gray first color gives way to the background.
        if (hex_to_hsv($colors[0])[1] < self::MINIMUM_SATURATION) {
            $colors[0] = $background;
        }

        return new self(self::vivid($background, 0.6), array_map(fn (string $color) => self::vivid($color), $colors));
    }

    /**
     * Returns the average color of the most colorful hues in a picture.
     *
     * @param string $contents
     *
     * @return string[]
     */
    public static function colorfulColors(string $contents): array
    {
        $picture = @imagecreatefromstring($contents);

        if ($picture === false) {
            return [];
        }

        $picture = imagescale($picture, 32, 32);
        $hues = [];

        for ($pixel = 0; $pixel < 32 * 32; $pixel++) {
            $color = imagecolorat($picture, $pixel % 32, intdiv($pixel, 32));
            $channels = [($color >> 16) & 0xFF, ($color >> 8) & 0xFF, $color & 0xFF];
            [$hue, $saturation, $brightness] = hex_to_hsv(vsprintf('#%02x%02x%02x', $channels));
            $weight = $saturation ** 2 * $brightness;
            $index = (int) round($hue / 30) % 12;
            $hues[$index] ??= ['weight' => 0, 'channels' => [0, 0, 0]];
            $hues[$index]['weight'] += $weight;

            foreach ($channels as $position => $channel) {
                $hues[$index]['channels'][$position] += $channel * $weight;
            }
        }

        $hues = collect($hues)->sortByDesc('weight')->values();
        $mainWeight = $hues->first()['weight'];

        if ($mainWeight / (32 * 32) < self::MINIMUM_COLORFULNESS) {
            return [];
        }

        return $hues->take(4)
            ->filter(fn (array $hue) => $hue['weight'] > $mainWeight * 0.02)
            ->map(fn (array $hue) => vsprintf('#%02X%02X%02X', array_map(fn (float $channel) => (int) round($channel / $hue['weight']), $hue['channels'])))
            ->all();
    }

    /**
     * Returns the CSS variables of the palette.
     *
     * @return string
     */
    public function css(): string
    {
        return '--card-base: ' . $this->base . '; ' . implode(' ', array_map(
            fn (string $color, int $index) => '--card-accent-' . ($index + 1) . ': ' . $color . ';',
            $this->accents,
            array_keys($this->accents)
        ));
    }

    /**
     * Returns a more colorful version of a color.
     *
     * @param string $color
     * @param float  $brightness
     *
     * @return string
     */
    private static function vivid(string $color, float $brightness = 1): string
    {
        [$hue, $saturation, $value] = hex_to_hsv($color);

        return hsv_to_hex($hue, min($saturation * 1.5, max($saturation, 0.85), 1), $value * $brightness);
    }

    /**
     * Returns a color darkened to the given luminance.
     *
     * @param string $color
     * @param float  $maximumLuminance
     *
     * @return string
     */
    private static function darkened(string $color, float $maximumLuminance): string
    {
        $channels = sscanf($color, '#%02x%02x%02x');

        while (self::luminance($channels) > $maximumLuminance) {
            $channels = array_map(fn (int|float $channel) => $channel * 0.96, $channels);
        }

        return vsprintf('#%02X%02X%02X', array_map(fn (int|float $channel) => (int) round($channel), $channels));
    }

    /**
     * Returns the relative luminance of a color.
     *
     * @param array $channels
     *
     * @return float
     */
    private static function luminance(array $channels): float
    {
        [$red, $green, $blue] = array_map(function (int|float $channel) {
            $channel /= 255;

            return $channel <= 0.04045 ? $channel / 12.92 : (($channel + 0.055) / 1.055) ** 2.4;
        }, $channels);

        return 0.2126 * $red + 0.7152 * $green + 0.0722 * $blue;
    }
}
