<?php

namespace App\Support\Media;

use App\Enums\MediaCollection;
use Imagick;
use ImagickException;
use Log;
use Process;
use Spatie\MediaLibrary\Support\File;
use Symfony\Component\Mime\MimeTypes;

class ImageUploadTransformer
{
    /**
     * Mime types the WebP encoder reads directly.
     *
     * @var string[]
     */
    public const array ENCODER_MIME_TYPES = [
        'image/jpeg',
        'image/jpg',
        'image/png',
        'image/webp',
    ];

    /**
     * Mime types that need Imagick to decode.
     *
     * @var string[]
     */
    private const array IMAGICK_MIME_TYPES = [
        'image/gif',
        'image/heic',
        'image/heif',
        'image/avif',
        'image/jxl',
        'image/tiff',
        'image/bmp',
        'image/x-ms-bmp',
    ];

    /**
     * Mime types browsers display natively.
     *
     * @var string[]
     */
    private const array BROWSER_MIME_TYPES = [
        'image/jpeg',
        'image/jpg',
        'image/png',
        'image/webp',
        'image/gif',
        'image/avif',
    ];

    /**
     * File type brands that mark an image sequence.
     *
     * @var string[]
     */
    private const array SEQUENCE_BRANDS = ['avis', 'msf1', 'hevs', 'hevm'];

    /**
     * The WebP quality images are encoded at.
     *
     * @var int
     */
    private const int WEBP_QUALITY = 80;

    /**
     * The WebP quality small images are encoded at.
     *
     * @var int
     */
    private const int SMALL_IMAGE_WEBP_QUALITY = 95;

    /**
     * The file size in bytes below which an image counts as small.
     *
     * @var int
     */
    private const int SMALL_IMAGE_BYTES = 24000;

    /**
     * Fit-within, never-upscale dimension caps keyed by media collection name.
     *
     * @var array<string, array{width: int, height: int}>
     */
    private const array DIMENSION_CAPS = [
        MediaCollection::Poster => ['width' => 1000, 'height' => 1500],
        MediaCollection::Banner => ['width' => 1920, 'height' => 1920],
        MediaCollection::Profile => ['width' => 400, 'height' => 400],
    ];

    /**
     * The largest size an image of the collection is kept at.
     *
     * @param string $collectionName
     *
     * @return array{width: int, height: int}|null
     */
    public static function dimensionCap(string $collectionName): ?array
    {
        return self::DIMENSION_CAPS[$collectionName] ?? null;
    }

    /**
     * Determines whether the file at the given path is eligible for pre-upload processing.
     *
     * @param string $filePath
     * @return bool
     */
    public static function isEligibleImage(string $filePath): bool
    {
        if (!is_file($filePath)) {
            return false;
        }

        $mimeType = File::getMimeType($filePath);

        if (in_array($mimeType, self::ENCODER_MIME_TYPES, true)) {
            return true;
        }

        return extension_loaded('imagick') && in_array($mimeType, self::IMAGICK_MIME_TYPES, true);
    }

    /**
     * Returns the file extensions accepted for image uploads.
     *
     * @return string[]
     */
    public static function acceptedExtensions(): array
    {
        $extensions = ['jpg', 'jpeg', 'png', 'apng', 'webp', 'gif'];

        if (extension_loaded('imagick')) {
            array_push($extensions, 'heic', 'heif', 'avif', 'jxl', 'tif', 'tiff', 'bmp');
        }

        return $extensions;
    }

    /**
     * Determines whether the image at the given path has more than one frame.
     *
     * @param string $filePath
     * @return bool
     */
    public static function isAnimated(string $filePath): bool
    {
        if (!is_file($filePath)) {
            return false;
        }

        $contents = file_get_contents($filePath);

        if ($contents === false) {
            return false;
        }

        return match (File::getMimeType($filePath)) {
            'image/gif' => self::isAnimatedGif($contents),
            'image/webp' => self::isAnimatedWebP($contents),
            'image/png', 'image/apng' => self::isAnimatedPng($contents),
            'image/heic', 'image/heif', 'image/avif' => self::hasSequenceBrand($contents),
            default => false,
        };
    }

    /**
     * Converts the local file at the given path to WebP in place.
     *
     * @param string $filePath
     * @param string $collectionName
     * @return bool
     */
    public function transform(string $filePath, string $collectionName): bool
    {
        if (!self::isEligibleImage($filePath)) {
            return false;
        }

        if (self::isAnimated($filePath)) {
            ImageMetadataStripper::strip($filePath);

            return false;
        }

        $mimeType = File::getMimeType($filePath);
        $originalBytes = filesize($filePath);
        $convertedPath = $filePath . '.webp';
        $normalizedPath = $filePath . '.png';
        $resizeDimensions = null;

        if (extension_loaded('imagick')) {
            $targetDimensions = $this->normalize($filePath, $normalizedPath, $collectionName);
            $sourcePath = $normalizedPath;
        } else {
            $encoderDimensions = $this->encoderDimensions($filePath, $collectionName);
            $targetDimensions = $encoderDimensions['target'] ?? null;
            $resizeDimensions = $encoderDimensions['resize'] ?? null;
            $sourcePath = $filePath;
        }

        if ($targetDimensions === null) {
            return false;
        }

        $quality = $originalBytes < self::SMALL_IMAGE_BYTES ? self::SMALL_IMAGE_WEBP_QUALITY : self::WEBP_QUALITY;
        $command = ['cwebp', '-quiet', '-metadata', 'icc', '-q', (string) $quality, '-m', '6', '-sharp_yuv'];

        if ($resizeDimensions !== null) {
            array_push($command, '-resize', (string) $resizeDimensions[0], (string) $resizeDimensions[1]);
        }

        array_push($command, $sourcePath, '-o', $convertedPath);

        $conversion = Process::run($command);

        if (is_file($normalizedPath)) {
            unlink($normalizedPath);
        }

        if (!$conversion->successful() || !is_file($convertedPath)) {
            Log::warning('Image upload conversion failed.', ['error' => trim($conversion->errorOutput())]);

            @unlink($convertedPath);

            return false;
        }

        $isConversionLarger = filesize($convertedPath) >= $originalBytes;
        $canKeepOriginal = in_array($mimeType, self::BROWSER_MIME_TYPES, true) && ImageMetadataStripper::canKeep($filePath);

        if ($isConversionLarger && $canKeepOriginal) {
            unlink($convertedPath);
            ImageMetadataStripper::strip($filePath);

            return false;
        }

        rename($convertedPath, $filePath);

        return true;
    }

    /**
     * Returns the given file name with the extension of the image the file at the given path holds.
     *
     * @param string $fileName
     * @param string $filePath
     * @return string
     */
    public static function fileNameForContents(string $fileName, string $filePath): string
    {
        return self::fileNameForMimeType($fileName, File::getMimeType($filePath));
    }

    /**
     * Returns the given file name with the extension of the given image mime type.
     *
     * @param string $fileName
     * @param string $mimeType
     * @return string
     */
    public static function fileNameForMimeType(string $fileName, string $mimeType): string
    {
        if (!str_starts_with($mimeType, 'image/')) {
            return $fileName;
        }

        $extension = MimeTypes::getDefault()->getExtensions($mimeType)[0] ?? null;

        return $extension === null ? $fileName : pathinfo($fileName, PATHINFO_FILENAME) . '.' . $extension;
    }

    /**
     * Writes an upright PNG copy of the image scaled to the collection's cap.
     *
     * @param string $filePath
     * @param string $normalizedPath
     * @param string $collectionName
     * @return array{0: int, 1: int}|null
     */
    protected function normalize(string $filePath, string $normalizedPath, string $collectionName): ?array
    {
        try {
            $image = new Imagick($filePath . '[0]');
            $image->autoOrient();

            if ($image->getImageColorspace() === Imagick::COLORSPACE_CMYK) {
                $image->transformImageColorspace(Imagick::COLORSPACE_SRGB);
            }

            [$targetWidth, $targetHeight] = $this->fitWithinCap($image->getImageWidth(), $image->getImageHeight(), $collectionName);

            if ($targetWidth !== $image->getImageWidth() || $targetHeight !== $image->getImageHeight()) {
                $image->resizeImage($targetWidth, $targetHeight, Imagick::FILTER_LANCZOS, 1);
            }

            $image->setImageDepth(8);
            $image->setImageFormat('png');
            $image->writeImage($normalizedPath);
            $image->clear();

            return [$targetWidth, $targetHeight];
        } catch (ImagickException $exception) {
            Log::warning('Image upload normalization failed.', ['error' => $exception->getMessage()]);

            if (is_file($normalizedPath)) {
                unlink($normalizedPath);
            }

            return null;
        }
    }

    /**
     * Returns the target and resize dimensions for encoding the image without Imagick.
     *
     * @param string $filePath
     * @param string $collectionName
     * @return array{target: array{0: int, 1: int}, resize: array{0: int, 1: int}|null}|null
     */
    protected function encoderDimensions(string $filePath, string $collectionName): ?array
    {
        if (!in_array(File::getMimeType($filePath), self::ENCODER_MIME_TYPES, true)) {
            return null;
        }

        $sourceDimensions = getimagesize($filePath);

        if ($sourceDimensions === false) {
            return null;
        }

        $targetDimensions = $this->fitWithinCap($sourceDimensions[0], $sourceDimensions[1], $collectionName);
        $needsResize = $targetDimensions[0] !== $sourceDimensions[0] || $targetDimensions[1] !== $sourceDimensions[1];

        return [
            'target' => $targetDimensions,
            'resize' => $needsResize ? $targetDimensions : null,
        ];
    }

    /**
     * Scales the given dimensions down to the collection's cap, preserving aspect ratio.
     *
     * @param int $width
     * @param int $height
     * @param string $collectionName
     * @return array{0: int, 1: int}
     */
    protected function fitWithinCap(int $width, int $height, string $collectionName): array
    {
        $dimensionCap = self::DIMENSION_CAPS[$collectionName] ?? null;

        if ($dimensionCap === null) {
            return [$width, $height];
        }

        $scale = min($dimensionCap['width'] / $width, $dimensionCap['height'] / $height, 1.0);

        return [max(1, (int) round($width * $scale)), max(1, (int) round($height * $scale))];
    }

    /**
     * Determines whether the GIF contents hold more than one frame.
     *
     * @param string $contents
     * @return bool
     */
    private static function isAnimatedGif(string $contents): bool
    {
        return preg_match_all('/\x00\x21\xF9\x04.{4}\x00[\x2C\x21]/s', $contents) > 1;
    }

    /**
     * Determines whether the WebP contents carry the animation flag.
     *
     * @param string $contents
     * @return bool
     */
    private static function isAnimatedWebP(string $contents): bool
    {
        if (strlen($contents) <= 20 || substr($contents, 12, 4) !== 'VP8X') {
            return false;
        }

        return (ord($contents[20]) & 0x02) !== 0;
    }

    /**
     * Determines whether the PNG contents declare animation control before the image data.
     *
     * @param string $contents
     * @return bool
     */
    private static function isAnimatedPng(string $contents): bool
    {
        $animationControlOffset = strpos($contents, 'acTL');
        $imageDataOffset = strpos($contents, 'IDAT');

        if ($animationControlOffset === false) {
            return false;
        }

        return $imageDataOffset === false || $animationControlOffset < $imageDataOffset;
    }

    /**
     * Determines whether the file type box of the media file lists an image sequence brand.
     *
     * @param string $contents
     * @return bool
     */
    private static function hasSequenceBrand(string $contents): bool
    {
        if (strlen($contents) < 16 || substr($contents, 4, 4) !== 'ftyp') {
            return false;
        }

        $boxSize = unpack('N', substr($contents, 0, 4))[1];
        $brands = str_split(substr($contents, 8, max(0, $boxSize - 8)), 4);

        return array_intersect($brands, self::SEQUENCE_BRANDS) !== [];
    }
}
