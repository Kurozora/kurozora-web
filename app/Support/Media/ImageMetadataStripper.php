<?php

namespace App\Support\Media;

use ErrorException;
use Spatie\MediaLibrary\Support\File;

class ImageMetadataStripper
{
    /**
     * JPEG segment markers that carry metadata.
     *
     * @var int[]
     */
    private const array JPEG_METADATA_MARKERS = [0xE1, 0xED, 0xFE];

    /**
     * PNG chunk types that carry metadata.
     *
     * @var string[]
     */
    private const array PNG_METADATA_CHUNKS = ['eXIf', 'tEXt', 'zTXt', 'iTXt', 'tIME'];

    /**
     * WebP chunk types that carry metadata.
     *
     * @var string[]
     */
    private const array WEBP_METADATA_CHUNKS = ['EXIF', 'XMP '];

    /**
     * WebP extended header flags for embedded EXIF and XMP.
     *
     * @var int
     */
    private const int WEBP_METADATA_FLAGS = 0x0C;

    /**
     * Determines whether the original at the given path can be kept once its metadata is stripped.
     *
     * @param string $filePath
     * @return bool
     */
    public static function canKeep(string $filePath): bool
    {
        return match (File::getMimeType($filePath)) {
            'image/jpeg', 'image/jpg' => self::jpegOrientation($filePath) <= 1 || !extension_loaded('imagick'),
            'image/avif', 'image/heic', 'image/heif' => !self::hasIsoMediaMetadata((string) file_get_contents($filePath)),
            default => true,
        };
    }

    /**
     * Removes metadata from the image at the given path without re-encoding it.
     *
     * @param string $filePath
     * @return bool
     */
    public static function strip(string $filePath): bool
    {
        $contents = file_get_contents($filePath);

        if ($contents === false) {
            return false;
        }

        $stripped = match (File::getMimeType($filePath)) {
            'image/jpeg', 'image/jpg' => self::jpegOrientation($filePath) <= 1 ? self::stripJpeg($contents) : null,
            'image/png', 'image/apng' => self::stripPng($contents),
            'image/webp' => self::stripWebP($contents),
            default => null,
        };

        if ($stripped === null || $stripped === $contents) {
            return false;
        }

        $strippedPath = $filePath . '.stripped';
        file_put_contents($strippedPath, $stripped);
        rename($strippedPath, $filePath);

        return true;
    }

    /**
     * Returns the EXIF orientation of the JPEG at the given path.
     *
     * @param string $filePath
     * @return int
     */
    private static function jpegOrientation(string $filePath): int
    {
        if (!function_exists('exif_read_data')) {
            return 1;
        }

        try {
            $exif = exif_read_data($filePath);
        } catch (ErrorException) {
            return 1;
        }

        return (int) (($exif ?: [])['Orientation'] ?? 1);
    }

    /**
     * Returns the JPEG contents without metadata segments.
     *
     * @param string $contents
     * @return string|null
     */
    private static function stripJpeg(string $contents): ?string
    {
        if (!str_starts_with($contents, "\xFF\xD8")) {
            return null;
        }

        $output = "\xFF\xD8";
        $offset = 2;
        $length = strlen($contents);

        while ($offset + 4 <= $length) {
            if ($contents[$offset] !== "\xFF") {
                return null;
            }

            if ($contents[$offset + 1] === "\xFF") {
                $offset++;
                continue;
            }

            $marker = ord($contents[$offset + 1]);

            if ($marker === 0xDA) {
                return $output . substr($contents, $offset);
            }

            $segmentLength = unpack('n', substr($contents, $offset + 2, 2))[1];

            if (!in_array($marker, self::JPEG_METADATA_MARKERS, true)) {
                $output .= substr($contents, $offset, $segmentLength + 2);
            }

            $offset += $segmentLength + 2;
        }

        return null;
    }

    /**
     * Returns the PNG contents without metadata chunks.
     *
     * @param string $contents
     * @return string|null
     */
    private static function stripPng(string $contents): ?string
    {
        if (!str_starts_with($contents, "\x89PNG\r\n\x1A\n")) {
            return null;
        }

        $output = substr($contents, 0, 8);
        $offset = 8;
        $length = strlen($contents);

        while ($offset + 12 <= $length) {
            $chunkLength = unpack('N', substr($contents, $offset, 4))[1];
            $chunkType = substr($contents, $offset + 4, 4);

            if (!in_array($chunkType, self::PNG_METADATA_CHUNKS, true)) {
                $output .= substr($contents, $offset, $chunkLength + 12);
            }

            $offset += $chunkLength + 12;

            if ($chunkType === 'IEND') {
                return $output;
            }
        }

        return null;
    }

    /**
     * Returns the WebP contents without metadata chunks.
     *
     * @param string $contents
     * @return string|null
     */
    private static function stripWebP(string $contents): ?string
    {
        if (!str_starts_with($contents, 'RIFF') || substr($contents, 8, 4) !== 'WEBP') {
            return null;
        }

        $body = '';
        $offset = 12;
        $length = strlen($contents);

        while ($offset + 8 <= $length) {
            $chunkType = substr($contents, $offset, 4);
            $chunkSize = unpack('V', substr($contents, $offset + 4, 4))[1];
            $paddedSize = $chunkSize + ($chunkSize % 2);
            $chunk = substr($contents, $offset, 8 + $paddedSize);

            if ($chunkType === 'VP8X') {
                $chunk[8] = chr(ord($chunk[8]) & ~self::WEBP_METADATA_FLAGS);
            }

            if (!in_array($chunkType, self::WEBP_METADATA_CHUNKS, true)) {
                $body .= $chunk;
            }

            $offset += 8 + $paddedSize;
        }

        return 'RIFF' . pack('V', strlen($body) + 4) . 'WEBP' . $body;
    }

    /**
     * Determines whether the metadata box of an ISO media file holds EXIF or XMP items.
     *
     * @param string $contents
     * @return bool
     */
    private static function hasIsoMediaMetadata(string $contents): bool
    {
        $offset = 0;
        $length = strlen($contents);

        while ($offset + 8 <= $length) {
            $boxSize = unpack('N', substr($contents, $offset, 4))[1];
            $boxType = substr($contents, $offset + 4, 4);

            if ($boxSize === 1) {
                $boxSize = (int) unpack('J', substr($contents, $offset + 8, 8))[1];
            } else if ($boxSize === 0) {
                $boxSize = $length - $offset;
            }

            if ($boxSize < 8) {
                return false;
            }

            if ($boxType === 'meta') {
                $metadataBox = substr($contents, $offset, $boxSize);

                return str_contains($metadataBox, 'Exif') || str_contains($metadataBox, 'application/rdf+xml');
            }

            $offset += $boxSize;
        }

        return false;
    }
}
