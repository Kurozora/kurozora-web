<?php

namespace App\Services;

use GdImage;
use RuntimeException;

class AppStorePremiereEventArtService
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
     * The height of the poster on the details page.
     *
     * @var int
     */
    const int DETAILS_POSTER_HEIGHT = 860;

    /**
     * The distance from the top of the details page to its poster.
     *
     * @var int
     */
    const int DETAILS_POSTER_TOP = 200;

    /**
     * The height of the poster on a card without key art.
     *
     * @var int
     */
    const int CARD_POSTER_HEIGHT = 900;

    /**
     * The corner radius of a poster.
     *
     * @var int
     */
    const int POSTER_RADIUS = 30;

    /**
     * The opacity of the shade over a blurred backdrop.
     *
     * @var float
     */
    const float BACKDROP_SHADE = 0.45;

    /**
     * The fraction of a backdrop's size it is blurred at.
     *
     * @var float
     */
    const float BACKDROP_BLUR_SCALE = 0.02;

    /**
     * The offset, spread and opacity of a poster's shadow.
     *
     * @var array
     */
    const array SHADOW = ['offset' => 24, 'spread' => 36, 'opacity' => 0.5];

    /**
     * The widest aspect ratio drift at which key art fills the card.
     *
     * @var float
     */
    const float KEY_ART_ASPECT_TOLERANCE = 0.2;

    /**
     * Render the event card from key art, or from the poster when there is none.
     *
     * @param string|null $keyArt
     * @param string $poster
     * @param string $absolutePath
     *
     * @return string
     */
    public function renderCard(?string $keyArt, string $poster, string $absolutePath): string
    {
        $card = $this->canvas(self::CARD_WIDTH, self::CARD_HEIGHT);

        if ($keyArt !== null) {
            $art = $this->decode($keyArt);
            $aspect = imagesx($art) / imagesy($art);

            if (abs($aspect - self::CARD_WIDTH / self::CARD_HEIGHT) <= self::KEY_ART_ASPECT_TOLERANCE) {
                $this->drawCover($card, $art, 0, 0, self::CARD_WIDTH, self::CARD_HEIGHT);

                return $this->save($card, $absolutePath);
            }
        }

        $image = $this->decode($poster);
        $this->drawBackdrop($card, $image);
        $this->drawPoster($card, $image, self::CARD_POSTER_HEIGHT, intdiv(self::CARD_HEIGHT - self::CARD_POSTER_HEIGHT, 2));

        return $this->save($card, $absolutePath);
    }

    /**
     * Render the event details page from the poster.
     *
     * @param string $poster
     * @param string $absolutePath
     *
     * @return string
     */
    public function renderDetails(string $poster, string $absolutePath): string
    {
        $details = $this->canvas(self::DETAILS_WIDTH, self::DETAILS_HEIGHT);
        $image = $this->decode($poster);

        $this->drawBackdrop($details, $image);
        $this->drawPoster($details, $image, self::DETAILS_POSTER_HEIGHT, self::DETAILS_POSTER_TOP);

        return $this->save($details, $absolutePath);
    }

    /**
     * Fill a canvas with a shaded blur of an image.
     *
     * @param GdImage $canvas
     * @param GdImage $image
     *
     * @return void
     */
    protected function drawBackdrop(GdImage $canvas, GdImage $image): void
    {
        $width = imagesx($canvas);
        $height = imagesy($canvas);
        $smallWidth = max(8, (int) round($width * self::BACKDROP_BLUR_SCALE));
        $smallHeight = max(8, (int) round($height * self::BACKDROP_BLUR_SCALE));

        $small = imagecreatetruecolor($smallWidth, $smallHeight);
        $this->drawCover($small, $image, 0, 0, $smallWidth, $smallHeight);

        $middle = imagecreatetruecolor($smallWidth * 4, $smallHeight * 4);
        imagecopyresampled($middle, $small, 0, 0, 0, 0, $smallWidth * 4, $smallHeight * 4, $smallWidth, $smallHeight);

        for ($pass = 0; $pass < 12; $pass++) {
            imagefilter($middle, IMG_FILTER_GAUSSIAN_BLUR);
        }

        imagecopyresampled($canvas, $middle, 0, 0, 0, 0, $width, $height, $smallWidth * 4, $smallHeight * 4);
        imagefilledrectangle($canvas, 0, 0, $width - 1, $height - 1, $this->color($canvas, [0, 0, 0], self::BACKDROP_SHADE));
    }

    /**
     * Draw a poster centered on a canvas with rounded corners and a soft shadow.
     *
     * @param GdImage $canvas
     * @param GdImage $image
     * @param int $height
     * @param int $top
     *
     * @return void
     */
    protected function drawPoster(GdImage $canvas, GdImage $image, int $height, int $top): void
    {
        $width = (int) round(imagesx($image) * $height / imagesy($image));
        $left = intdiv(imagesx($canvas) - $width, 2);

        $this->drawShadow($canvas, $left, $top + self::SHADOW['offset'], $left + $width, $top + self::SHADOW['offset'] + $height);

        $poster = imagecreatetruecolor($width, $height);
        imagealphablending($poster, false);
        imagesavealpha($poster, true);
        imagecopyresampled($poster, $image, 0, 0, 0, 0, $width, $height, imagesx($image), imagesy($image));
        $this->roundCorners($poster, self::POSTER_RADIUS);

        imagecopy($canvas, $poster, $left, $top, 0, 0, $width, $height);
    }

    /**
     * Darken a soft area around a rectangle.
     *
     * @param GdImage $canvas
     * @param int $left
     * @param int $top
     * @param int $right
     * @param int $bottom
     *
     * @return void
     */
    protected function drawShadow(GdImage $canvas, int $left, int $top, int $right, int $bottom): void
    {
        $spread = self::SHADOW['spread'];
        $layerOpacity = 1 - (1 - self::SHADOW['opacity']) ** (1 / $spread);
        $color = $this->color($canvas, [0, 0, 0], $layerOpacity);

        for ($grow = 0; $grow < $spread; $grow++) {
            $outset = $spread / 2 - $grow;
            $points = $this->roundedRectangle($left - $outset, $top - $outset, $right + $outset, $bottom + $outset, max(1, self::POSTER_RADIUS + $outset));
            imagefilledpolygon($canvas, $points, $color);
        }
    }

    /**
     * The points of a rounded rectangle.
     *
     * @param float $left
     * @param float $top
     * @param float $right
     * @param float $bottom
     * @param float $radius
     *
     * @return array
     */
    protected function roundedRectangle(float $left, float $top, float $right, float $bottom, float $radius): array
    {
        $corners = [
            [$right - $radius, $top + $radius, -90],
            [$right - $radius, $bottom - $radius, 0],
            [$left + $radius, $bottom - $radius, 90],
            [$left + $radius, $top + $radius, 180],
        ];
        $points = [];

        foreach ($corners as [$centerX, $centerY, $startAngle]) {
            for ($step = 0; $step <= 6; $step++) {
                $angle = deg2rad($startAngle + $step * 15);
                $points[] = (int) round($centerX + $radius * cos($angle));
                $points[] = (int) round($centerY + $radius * sin($angle));
            }
        }

        return $points;
    }

    /**
     * Make an image's corners transparent with antialiased edges.
     *
     * @param GdImage $image
     * @param int $radius
     *
     * @return void
     */
    protected function roundCorners(GdImage $image, int $radius): void
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $corners = [
            [0, 0, $radius, $radius],
            [$width - $radius, 0, $width - $radius - 1, $radius],
            [0, $height - $radius, $radius, $height - $radius - 1],
            [$width - $radius, $height - $radius, $width - $radius - 1, $height - $radius - 1],
        ];

        foreach ($corners as [$startX, $startY, $centerX, $centerY]) {
            for ($x = $startX; $x < $startX + $radius; $x++) {
                for ($y = $startY; $y < $startY + $radius; $y++) {
                    $coverage = max(0.0, min(1.0, $radius - hypot($x - $centerX, $y - $centerY) + 0.5));

                    if ($coverage >= 1.0) {
                        continue;
                    }

                    $pixel = imagecolorat($image, $x, $y);
                    $alpha = 127 - (int) round((127 - (($pixel >> 24) & 0x7F)) * $coverage);
                    imagesetpixel($image, $x, $y, imagecolorallocatealpha($image, ($pixel >> 16) & 0xFF, ($pixel >> 8) & 0xFF, $pixel & 0xFF, $alpha));
                }
            }
        }
    }

    /**
     * Scale an image to fill a rectangle around its center.
     *
     * @param GdImage $canvas
     * @param GdImage $source
     * @param int $x
     * @param int $y
     * @param int $width
     * @param int $height
     *
     * @return void
     */
    protected function drawCover(GdImage $canvas, GdImage $source, int $x, int $y, int $width, int $height): void
    {
        $sourceWidth = imagesx($source);
        $sourceHeight = imagesy($source);
        $scale = max($width / $sourceWidth, $height / $sourceHeight);

        $cropWidth = (int) round($width / $scale);
        $cropHeight = (int) round($height / $scale);
        $cropX = intdiv($sourceWidth - $cropWidth, 2);
        $cropY = intdiv($sourceHeight - $cropHeight, 2);

        imagecopyresampled($canvas, $source, $x, $y, $cropX, $cropY, $width, $height, $cropWidth, $cropHeight);
    }

    /**
     * Allocate a color with an opacity.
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
     * Create an opaque black canvas.
     *
     * @param int $width
     * @param int $height
     *
     * @return GdImage
     */
    protected function canvas(int $width, int $height): GdImage
    {
        $canvas = imagecreatetruecolor($width, $height);
        imagealphablending($canvas, true);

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
            throw new RuntimeException('Premiere event art could not be decoded.');
        }

        if (!imageistruecolor($image)) {
            imagepalettetotruecolor($image);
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
            throw new RuntimeException(sprintf('Premiere event art was not written to %s.', $absolutePath));
        }

        return $absolutePath;
    }
}
