<?php

namespace App\Services;

use Carbon\Carbon;
use GdImage;
use RuntimeException;

class AppStoreSeasonalEventArtService
{
    /**
     * The width of the event card.
     *
     * @var int
     */
    const int CARD_WIDTH = 1920;

    /**
     * The height of the event card.
     *
     * @var int
     */
    const int CARD_HEIGHT = 1080;

    /**
     * The number of poster columns on the event card.
     *
     * @var int
     */
    const int CARD_COLUMNS = 5;

    /**
     * The number of poster rows on the event card.
     *
     * @var int
     */
    const int CARD_ROWS = 2;

    /**
     * The number of posters the event card shows.
     *
     * @var int
     */
    const int CARD_POSTER_COUNT = self::CARD_COLUMNS * self::CARD_ROWS;

    /**
     * The space between posters on the event card.
     *
     * @var int
     */
    const int CARD_GAP = 4;

    /**
     * The color behind the posters on the event card.
     *
     * @var array
     */
    const array CARD_BACKGROUND = [255, 147, 0];

    /**
     * The width of the event details page.
     *
     * @var int
     */
    const int DETAILS_WIDTH = 1080;

    /**
     * The height of the event details page.
     *
     * @var int
     */
    const int DETAILS_HEIGHT = 1920;

    /**
     * The number of premieres the event details page shows.
     *
     * @var int
     */
    const int DETAILS_PREMIERE_COUNT = 5;

    /**
     * The width of the key art on the right of each premiere band.
     *
     * @var int
     */
    const int BAND_ART_WIDTH = 540;

    /**
     * The width over which the key art fades into its band.
     *
     * @var int
     */
    const int BAND_FADE_WIDTH = 160;

    /**
     * The vertical point of a poster kept in view when it is cropped to a band.
     *
     * @var float
     */
    const float BAND_ART_FOCUS = 0.35;

    /**
     * The fewest degrees between the hues of neighboring bands.
     *
     * @var float
     */
    const float MINIMUM_HUE_DISTANCE = 30.0;

    /**
     * The smallest share of the strongest hue another hue needs to color a band.
     *
     * @var float
     */
    const float MINIMUM_HUE_SHARE = 0.15;

    /**
     * The lightnesses tried, darkest first, for the accent color of a premiere date.
     *
     * @var array
     */
    const array ACCENT_LIGHTNESSES = [0.72, 0.76, 0.8, 0.84, 0.88];

    /**
     * The lowest contrast ratio a premiere date keeps against its band.
     *
     * @var float
     */
    const float MINIMUM_ACCENT_CONTRAST = 4.5;

    /**
     * The leading margin of the text in each premiere band.
     *
     * @var int
     */
    const int BAND_TEXT_X = 52;

    /**
     * The space between the text in each premiere band and its key art.
     *
     * @var int
     */
    const int BAND_TEXT_GAP = 28;

    /**
     * The widest a line of text in a premiere band may be.
     *
     * @var int
     */
    const int BAND_TEXT_WIDTH = self::DETAILS_WIDTH - self::BAND_ART_WIDTH - self::BAND_TEXT_GAP - self::BAND_TEXT_X;

    /**
     * The space kept above and below the text in each premiere band.
     *
     * @var int
     */
    const int BAND_TEXT_PADDING = 32;

    /**
     * The title sizes tried, largest first.
     *
     * @var array
     */
    const array TITLE_SIZES = [64, 60, 56, 52, 48, 44, 40, 36, 32, 28];

    /**
     * The smallest size a full title keeps before a shorter name is tried.
     *
     * @var int
     */
    const int PREFERRED_TITLE_SIZE = 48;

    /**
     * The most lines a title takes at a preferred size.
     *
     * @var int
     */
    const int PREFERRED_TITLE_LINES = 2;

    /**
     * The most lines a title takes below the preferred sizes.
     *
     * @var int
     */
    const int MAX_TITLE_LINES = 3;

    /**
     * The label sizes tried, largest first, until a label fits on two lines.
     *
     * @var array
     */
    const array LABEL_SIZES = [24, 22, 20, 18];

    /**
     * The most lines a label takes before a smaller size is tried.
     *
     * @var int
     */
    const int MAX_LABEL_LINES = 2;

    /**
     * The premiere date sizes tried, largest first, until the date fits on one line.
     *
     * @var array
     */
    const array DATE_SIZES = [58, 52, 46, 40];

    /**
     * The ratio between a pixel size and the point size GD expects.
     *
     * @var float
     */
    const float POINTS_PER_PIXEL = 0.75;

    /**
     * The font used for titles and dates.
     *
     * @var string
     */
    protected string $heavyFont;

    /**
     * The font used for labels.
     *
     * @var string
     */
    protected string $boldFont;

    /**
     * Create a new seasonal event art service instance.
     */
    public function __construct()
    {
        $this->heavyFont = resource_path('fonts/inter/InterDisplay-Black.ttf');
        $this->boldFont = resource_path('fonts/inter/InterDisplay-Bold.ttf');
    }

    /**
     * Render the 1920x1080 event card as a grid of posters.
     *
     * @param array $posters The encoded poster images, in reading order.
     * @param string $absolutePath
     *
     * @return string
     */
    public function renderCard(array $posters, string $absolutePath): string
    {
        if (count($posters) < self::CARD_POSTER_COUNT) {
            throw new RuntimeException(sprintf('The event card needs %d posters, %d were given.', self::CARD_POSTER_COUNT, count($posters)));
        }

        $canvas = $this->canvas(self::CARD_WIDTH, self::CARD_HEIGHT, self::CARD_BACKGROUND);
        $posters = array_values(array_slice($posters, 0, self::CARD_POSTER_COUNT));

        foreach ($posters as $index => $contents) {
            $column = $index % self::CARD_COLUMNS;
            $row = intdiv($index, self::CARD_COLUMNS);

            [$x, $width] = $this->track($column, self::CARD_COLUMNS, self::CARD_WIDTH);
            [$y, $height] = $this->track($row, self::CARD_ROWS, self::CARD_HEIGHT);

            $poster = $this->decode($contents);
            $this->drawCover($canvas, $poster, $x, $y, $width, $height, 0.5);
        }

        return $this->save($canvas, $absolutePath);
    }

    /**
     * Render the 1080x1920 event details page as one band per premiere.
     *
     * @param array $premieres Each premiere's `title`, optional `shortTitles` and `label`, `date` and encoded `poster`.
     * @param string $absolutePath
     *
     * @return string
     */
    public function renderDetails(array $premieres, string $absolutePath): string
    {
        if (count($premieres) < self::DETAILS_PREMIERE_COUNT) {
            throw new RuntimeException(sprintf('The event details page needs %d premieres, %d were given.', self::DETAILS_PREMIERE_COUNT, count($premieres)));
        }

        $canvas = $this->canvas(self::DETAILS_WIDTH, self::DETAILS_HEIGHT, [0, 0, 0]);
        $bandHeight = intdiv(self::DETAILS_HEIGHT, self::DETAILS_PREMIERE_COUNT);
        $premieres = array_values(array_slice($premieres, 0, self::DETAILS_PREMIERE_COUNT));
        $previousHue = null;

        foreach ($premieres as $index => $premiere) {
            $previousHue = $this->drawBand($canvas, $premiere, $index * $bandHeight, $bandHeight, $previousHue);
        }

        return $this->save($canvas, $absolutePath);
    }

    /**
     * Draw one premiere's band.
     *
     * @param GdImage $canvas
     * @param array $premiere
     * @param int $top
     * @param int $height
     * @param float|null $previousHue The hue of the band above.
     *
     * @return float|null The hue of the band.
     */
    protected function drawBand(GdImage $canvas, array $premiere, int $top, int $height, ?float $previousHue): ?float
    {
        $poster = $this->decode($premiere['poster']);
        $hue = $this->bandHue($this->vividHues($poster), $previousHue);

        $background = $hue === null ? $this->hslToRgb(220, 0.12, 0.22) : $this->hslToRgb($hue, 0.55, 0.32);
        $accent = $hue === null ? self::CARD_BACKGROUND : $this->accent($hue, $background);

        imagefilledrectangle($canvas, 0, $top, self::DETAILS_WIDTH - 1, $top + $height - 1, $this->color($canvas, $background));

        $artX = self::DETAILS_WIDTH - self::BAND_ART_WIDTH;
        $this->drawCover($canvas, $poster, $artX, $top, self::BAND_ART_WIDTH, $height, self::BAND_ART_FOCUS);
        $this->drawFade($canvas, $background, $artX, $top, self::BAND_FADE_WIDTH, $height);

        $this->drawBandText($canvas, $premiere, $accent, $top, $height);

        return $hue;
    }

    /**
     * Pick the most vivid hue that stands apart from the band above.
     *
     * @param array $hues The poster's vivid hues, strongest first.
     * @param float|null $previousHue
     *
     * @return float|null
     */
    protected function bandHue(array $hues, ?float $previousHue): ?float
    {
        if ($hues === [] || $previousHue === null) {
            return $hues[0] ?? null;
        }

        foreach ($hues as $hue) {
            $distance = abs($hue - $previousHue);

            if (min($distance, 360 - $distance) >= self::MINIMUM_HUE_DISTANCE) {
                return $hue;
            }
        }

        return $hues[0];
    }

    /**
     * The complementary color of a band's hue at the first lightness that reads against the band.
     *
     * @param float $hue
     * @param array $background
     *
     * @return array
     */
    protected function accent(float $hue, array $background): array
    {
        $complement = fmod($hue + 180, 360);
        $accent = $background;

        foreach (self::ACCENT_LIGHTNESSES as $lightness) {
            $accent = $this->hslToRgb($complement, 0.85, $lightness);

            if ($this->contrast($accent, $background) >= self::MINIMUM_ACCENT_CONTRAST) {
                break;
            }
        }

        return $accent;
    }

    /**
     * The contrast ratio between two colors.
     *
     * @param array $first
     * @param array $second
     *
     * @return float
     */
    protected function contrast(array $first, array $second): float
    {
        $luminances = array_map(function (array $rgb): float {
            $channels = array_map(function (int $channel): float {
                $channel /= 255;

                return $channel <= 0.04045 ? $channel / 12.92 : (($channel + 0.055) / 1.055) ** 2.4;
            }, $rgb);

            return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
        }, array($first, $second));

        return (max($luminances) + 0.05) / (min($luminances) + 0.05);
    }

    /**
     * Draw a band's title, label and date as one vertically centered block.
     *
     * @param GdImage $canvas
     * @param array $premiere
     * @param array $accent
     * @param int $top
     * @param int $height
     *
     * @return void
     */
    protected function drawBandText(GdImage $canvas, array $premiere, array $accent, int $top, int $height): void
    {
        [$labelSize, $labelLines] = $this->fitLabel($premiere['label'] ?? null);

        /** @var Carbon $date */
        $date = $premiere['date'];
        $month = mb_strtoupper($date->format('F'));
        $day = $date->format('j');
        $dateSize = $this->fitDate($month . ' ' . $day);

        $labelLineHeight = (int) round($labelSize * 1.25);
        $titleGap = 26;
        $labelGap = 6;

        $footerHeight = $titleGap
            + count($labelLines) * $labelLineHeight
            + ($labelLines === [] ? 0 : $labelGap)
            + $this->capHeight($dateSize);

        [$titleSize, $titleLines] = $this->fitTitle($premiere['title'], $premiere['shortTitles'] ?? [], $height - 2 * self::BAND_TEXT_PADDING - $footerHeight);
        $titleLineHeight = $this->titleLineHeight($titleSize);

        $white = $this->color($canvas, [255, 255, 255]);
        $muted = $this->color($canvas, [255, 255, 255], 0.85);
        $y = $top + intdiv($height - count($titleLines) * $titleLineHeight - $footerHeight, 2);

        foreach ($titleLines as $line) {
            $baseline = $y + $this->capHeight($titleSize) + intdiv($titleLineHeight - $this->capHeight($titleSize), 2);
            $this->drawText($canvas, $line, $this->heavyFont, $titleSize, self::BAND_TEXT_X, $baseline, $white);
            $y += $titleLineHeight;
        }

        $y += $titleGap;

        foreach ($labelLines as $line) {
            $this->drawText($canvas, $line, $this->boldFont, $labelSize, self::BAND_TEXT_X, $y + $this->capHeight($labelSize), $muted);
            $y += $labelLineHeight;
        }

        if ($labelLines !== []) {
            $y += $labelGap;
        }

        $baseline = $y + $this->capHeight($dateSize);

        $this->drawText($canvas, $month, $this->heavyFont, $dateSize, self::BAND_TEXT_X, $baseline, $this->color($canvas, $accent));
        $dayX = self::BAND_TEXT_X + $this->textWidth($month . ' ', $this->heavyFont, $dateSize);
        $this->drawText($canvas, $day, $this->heavyFont, $dateSize, $dayX, $baseline, $white);
    }

    /**
     * Pick the title or one of its shorter names, and the largest size at which it fits a band.
     *
     * @param string $title
     * @param array $shortTitles
     * @param int $availableHeight
     *
     * @return array The size and the lines.
     */
    protected function fitTitle(string $title, array $shortTitles, int $availableHeight): array
    {
        $title = mb_strtoupper(trim($title));
        $shortTitles = array_filter(
            array_map(fn (string $name): string => mb_strtoupper(trim($name)), $shortTitles),
            fn (string $name): bool => $name !== '' && mb_strlen($name) < mb_strlen($title)
        );
        usort($shortTitles, fn (string $first, string $second): int => mb_strlen($second) <=> mb_strlen($first));

        $names = array_values(array_unique(array_merge(array($title), $shortTitles)));
        $preferredSizes = array_filter(self::TITLE_SIZES, fn (int $size): bool => $size >= self::PREFERRED_TITLE_SIZE);
        $smallerSizes = array_filter(self::TITLE_SIZES, fn (int $size): bool => $size < self::PREFERRED_TITLE_SIZE);

        foreach ($names as $name) {
            foreach ($preferredSizes as $size) {
                if ($lines = $this->fitLines($name, $size, self::PREFERRED_TITLE_LINES, $availableHeight)) {
                    return [$size, $lines];
                }
            }
        }

        foreach (array(self::MAX_TITLE_LINES, PHP_INT_MAX) as $maxLines) {
            foreach ($smallerSizes as $size) {
                foreach ($names as $name) {
                    if ($lines = $this->fitLines($name, $size, $maxLines, $availableHeight)) {
                        return [$size, $lines];
                    }
                }
            }
        }

        throw new RuntimeException(sprintf('The title %s does not fit its premiere band.', $title));
    }

    /**
     * Wrap a name when it fits a band in at most the given number of lines.
     *
     * @param string $name
     * @param int $size
     * @param int $maxLines
     * @param int $availableHeight
     *
     * @return array|null
     */
    protected function fitLines(string $name, int $size, int $maxLines, int $availableHeight): ?array
    {
        $lines = $this->wrap($name, $this->heavyFont, $size);

        if (count($lines) > $maxLines || count($lines) * $this->titleLineHeight($size) > $availableHeight) {
            return null;
        }

        return $this->fitsWidth($lines, $this->heavyFont, $size) ? $lines : null;
    }

    /**
     * Pick the largest label size that fits on two lines.
     *
     * @param string|null $label
     *
     * @return array The size and the lines.
     */
    protected function fitLabel(?string $label): array
    {
        $label = mb_strtoupper(trim((string) $label));

        if ($label === '') {
            return array(self::LABEL_SIZES[0], []);
        }

        foreach (self::LABEL_SIZES as $size) {
            $lines = $this->wrap($label, $this->boldFont, $size);

            if (count($lines) <= self::MAX_LABEL_LINES && $this->fitsWidth($lines, $this->boldFont, $size)) {
                return [$size, $lines];
            }
        }

        $smallestSize = self::LABEL_SIZES[array_key_last(self::LABEL_SIZES)];

        return [$smallestSize, $this->wrap($label, $this->boldFont, $smallestSize)];
    }

    /**
     * Pick the largest date size that fits on one line.
     *
     * @param string $date
     *
     * @return int
     */
    protected function fitDate(string $date): int
    {
        foreach (self::DATE_SIZES as $size) {
            if ($this->textWidth($date, $this->heavyFont, $size) <= self::BAND_TEXT_WIDTH) {
                return $size;
            }
        }

        return self::DATE_SIZES[array_key_last(self::DATE_SIZES)];
    }

    /**
     * The distance between the baselines of a title's lines.
     *
     * @param int $size
     *
     * @return int
     */
    protected function titleLineHeight(int $size): int
    {
        return (int) round($size * 0.98);
    }

    /**
     * Break text into lines no wider than a band's text column.
     *
     * @param string $text
     * @param string $font
     * @param int $size
     *
     * @return array
     */
    protected function wrap(string $text, string $font, int $size): array
    {
        $lines = [];
        $line = '';

        foreach (preg_split('/\s+/u', trim($text)) as $word) {
            $candidate = $line === '' ? $word : $line . ' ' . $word;

            if ($line !== '' && $this->textWidth($candidate, $font, $size) > self::BAND_TEXT_WIDTH) {
                $lines[] = $line;
                $line = $word;
            } else {
                $line = $candidate;
            }
        }

        if ($line !== '') {
            $lines[] = $line;
        }

        return $lines;
    }

    /**
     * Determine whether every line fits a band's text column.
     *
     * @param array $lines
     * @param string $font
     * @param int $size
     *
     * @return bool
     */
    protected function fitsWidth(array $lines, string $font, int $size): bool
    {
        foreach ($lines as $line) {
            if ($this->textWidth($line, $font, $size) > self::BAND_TEXT_WIDTH) {
                return false;
            }
        }

        return true;
    }

    /**
     * Measure the advance width of a line of text.
     *
     * @param string $text
     * @param string $font
     * @param int $size
     *
     * @return int
     */
    protected function textWidth(string $text, string $font, int $size): int
    {
        $box = imagettfbbox($size * self::POINTS_PER_PIXEL, 0, $font, $text);

        if ($box === false) {
            throw new RuntimeException(sprintf('The font at %s could not measure text.', $font));
        }

        return $box[2] - $box[0];
    }

    /**
     * Measure the height of a capital letter at a size.
     *
     * @param int $size
     *
     * @return int
     */
    protected function capHeight(int $size): int
    {
        $box = imagettfbbox($size * self::POINTS_PER_PIXEL, 0, $this->heavyFont, 'H');

        if ($box === false) {
            throw new RuntimeException(sprintf('The font at %s could not measure text.', $this->heavyFont));
        }

        return $box[1] - $box[7];
    }

    /**
     * Draw a line of text with its baseline at the given point.
     *
     * @param GdImage $canvas
     * @param string $text
     * @param string $font
     * @param int $size
     * @param int $x
     * @param int $baseline
     * @param int $color
     *
     * @return void
     */
    protected function drawText(GdImage $canvas, string $text, string $font, int $size, int $x, int $baseline, int $color): void
    {
        if (imagettftext($canvas, $size * self::POINTS_PER_PIXEL, 0, $x, $baseline, $color, $font, $text) === false) {
            throw new RuntimeException(sprintf('The font at %s could not draw text.', $font));
        }
    }

    /**
     * Scale an image to cover a frame.
     *
     * @param GdImage $canvas
     * @param GdImage $source
     * @param int $x
     * @param int $y
     * @param int $width
     * @param int $height
     * @param float $focus The vertical point of the source kept in view, from 0 at the top to 1 at the bottom.
     *
     * @return void
     */
    protected function drawCover(GdImage $canvas, GdImage $source, int $x, int $y, int $width, int $height, float $focus): void
    {
        $sourceWidth = imagesx($source);
        $sourceHeight = imagesy($source);
        $scale = max($width / $sourceWidth, $height / $sourceHeight);

        $cropWidth = (int) round($width / $scale);
        $cropHeight = (int) round($height / $scale);
        $cropX = intdiv($sourceWidth - $cropWidth, 2);
        $cropY = (int) round(($sourceHeight - $cropHeight) * $focus);

        imagecopyresampled($canvas, $source, $x, $y, $cropX, $cropY, $width, $height, $cropWidth, $cropHeight);
    }

    /**
     * Fade the leading edge of a band's key art into the band's color.
     *
     * @param GdImage $canvas
     * @param array $rgb
     * @param int $x
     * @param int $y
     * @param int $width
     * @param int $height
     *
     * @return void
     */
    protected function drawFade(GdImage $canvas, array $rgb, int $x, int $y, int $width, int $height): void
    {
        for ($offset = 0; $offset < $width; $offset++) {
            $progress = $offset / ($width - 1);
            $opacity = 1 - $progress * $progress * (3 - 2 * $progress);

            imageline($canvas, $x + $offset, $y, $x + $offset, $y + $height - 1, $this->color($canvas, $rgb, $opacity));
        }
    }

    /**
     * Find the hues a poster's vivid pixels share, strongest first.
     *
     * @param GdImage $poster
     *
     * @return array The hues in degrees.
     */
    protected function vividHues(GdImage $poster): array
    {
        $sampleWidth = 24;
        $sampleHeight = 34;
        $sample = imagecreatetruecolor($sampleWidth, $sampleHeight);
        imagecopyresampled($sample, $poster, 0, 0, 0, 0, $sampleWidth, $sampleHeight, imagesx($poster), imagesy($poster));

        $weights = array_fill(0, 36, 0.0);
        $hueSums = array_fill(0, 36, 0.0);

        for ($x = 0; $x < $sampleWidth; $x++) {
            for ($y = 0; $y < $sampleHeight; $y++) {
                $pixel = imagecolorat($sample, $x, $y);
                [$hue, $saturation, $lightness] = $this->rgbToHsl(($pixel >> 16) & 0xFF, ($pixel >> 8) & 0xFF, $pixel & 0xFF);

                if ($saturation < 0.25 || $lightness < 0.15 || $lightness > 0.85) {
                    continue;
                }

                $weight = $saturation * (1 - abs($lightness - 0.5) * 2);
                $bucket = (int) floor($hue / 10) % 36;

                $weights[$bucket] += $weight;
                $hueSums[$bucket] += $hue * $weight;
            }
        }

        $threshold = max($weights) * self::MINIMUM_HUE_SHARE;
        $buckets = array_filter($weights, fn (float $weight): bool => $weight > 0 && $weight >= $threshold);
        arsort($buckets);

        return array_values(array_map(fn (int $bucket): float => $hueSums[$bucket] / $weights[$bucket], array_keys($buckets)));
    }

    /**
     * Convert an RGB color to hue, saturation and lightness.
     *
     * @param int $red
     * @param int $green
     * @param int $blue
     *
     * @return array The hue in degrees, and the saturation and lightness from 0 to 1.
     */
    protected function rgbToHsl(int $red, int $green, int $blue): array
    {
        $red /= 255;
        $green /= 255;
        $blue /= 255;

        $max = max($red, $green, $blue);
        $min = min($red, $green, $blue);
        $lightness = ($max + $min) / 2;
        $delta = $max - $min;

        if ($delta == 0) {
            return [0.0, 0.0, $lightness];
        }

        $saturation = $delta / (1 - abs(2 * $lightness - 1));

        $hue = match ($max) {
            $red => fmod(($green - $blue) / $delta, 6),
            $green => ($blue - $red) / $delta + 2,
            default => ($red - $green) / $delta + 4,
        };

        return [fmod($hue * 60 + 360, 360), $saturation, $lightness];
    }

    /**
     * Convert hue, saturation and lightness to an RGB color.
     *
     * @param float $hue
     * @param float $saturation
     * @param float $lightness
     *
     * @return array
     */
    protected function hslToRgb(float $hue, float $saturation, float $lightness): array
    {
        $chroma = (1 - abs(2 * $lightness - 1)) * $saturation;
        $secondary = $chroma * (1 - abs(fmod($hue / 60, 2) - 1));
        $match = $lightness - $chroma / 2;

        [$red, $green, $blue] = match ((int) floor($hue / 60) % 6) {
            0 => [$chroma, $secondary, 0],
            1 => [$secondary, $chroma, 0],
            2 => [0, $chroma, $secondary],
            3 => [0, $secondary, $chroma],
            4 => [$secondary, 0, $chroma],
            default => [$chroma, 0, $secondary],
        };

        return [
            (int) round(($red + $match) * 255),
            (int) round(($green + $match) * 255),
            (int) round(($blue + $match) * 255),
        ];
    }

    /**
     * Split a length into equal tracks separated by the card gap.
     *
     * @param int $index
     * @param int $count
     * @param int $length
     *
     * @return array The track's start and size.
     */
    protected function track(int $index, int $count, int $length): array
    {
        $pitch = ($length + self::CARD_GAP) / $count;
        $start = (int) round($index * $pitch);
        $end = (int) round(($index + 1) * $pitch) - self::CARD_GAP;

        return [$start, $end - $start];
    }

    /**
     * Allocate a color with an optional opacity.
     *
     * @param GdImage $canvas
     * @param array $rgb
     * @param float $opacity
     *
     * @return int
     */
    protected function color(GdImage $canvas, array $rgb, float $opacity = 1.0): int
    {
        $alpha = (int) round(127 * (1 - max(0.0, min(1.0, $opacity))));

        return imagecolorallocatealpha($canvas, $rgb[0], $rgb[1], $rgb[2], $alpha);
    }

    /**
     * Create an opaque canvas filled with one color.
     *
     * @param int $width
     * @param int $height
     * @param array $rgb
     *
     * @return GdImage
     */
    protected function canvas(int $width, int $height, array $rgb): GdImage
    {
        $canvas = imagecreatetruecolor($width, $height);
        imagealphablending($canvas, true);
        imagefilledrectangle($canvas, 0, 0, $width - 1, $height - 1, $this->color($canvas, $rgb));

        return $canvas;
    }

    /**
     * Decode an encoded image.
     *
     * @param string $contents
     *
     * @return GdImage
     */
    protected function decode(string $contents): GdImage
    {
        $image = @imagecreatefromstring($contents);

        if ($image === false) {
            throw new RuntimeException('An event poster could not be decoded.');
        }

        return $image;
    }

    /**
     * Write a canvas to disk as a PNG.
     *
     * @param GdImage $canvas
     * @param string $absolutePath
     *
     * @return string
     */
    protected function save(GdImage $canvas, string $absolutePath): string
    {
        $directory = dirname($absolutePath);

        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new RuntimeException(sprintf('The directory %s could not be created.', $directory));
        }

        if (!imagepng($canvas, $absolutePath, 6)) {
            throw new RuntimeException(sprintf('Event art was not written to %s.', $absolutePath));
        }

        return $absolutePath;
    }
}
