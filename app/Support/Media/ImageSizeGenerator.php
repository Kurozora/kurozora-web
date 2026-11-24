<?php

namespace App\Support\Media;

use App\Enums\MediaCollection;
use App\Models\User;
use Log;
use Process;
use Spatie\MediaLibrary\Conversions\Conversion;
use Spatie\MediaLibrary\MediaCollections\Exceptions\FileDoesNotExist;
use Spatie\MediaLibrary\MediaCollections\Filesystem;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\MediaLibrary\Support\File;

class ImageSizeGenerator
{
    /**
     * The boxes sized copies fit inside per media collection.
     *
     * @var array<string, array<int, array{0: int, 1: int}>>
     */
    private const array BOXES = [
        MediaCollection::Poster => [[240, 360], [480, 720]],
        MediaCollection::Banner => [[640, 360], [1280, 720]],
    ];

    /**
     * The WebP quality sized copies are encoded at per media collection.
     *
     * @var array<string, int>
     */
    private const array COPY_QUALITIES = [
        MediaCollection::Poster => 60,
        MediaCollection::Banner => 70,
    ];

    /**
     * Returns the boxes the given collection's sized copies fit inside.
     *
     * @param string $collectionName
     * @return array<int, array{0: int, 1: int}>
     */
    public static function boxesFor(string $collectionName): array
    {
        return self::BOXES[$collectionName] ?? [];
    }

    /**
     * Returns the conversion name of the given box.
     *
     * @param array{0: int, 1: int} $box
     * @return string
     */
    public static function conversionName(array $box): string
    {
        return $box[0] . 'x' . $box[1] . 'bb';
    }

    /**
     * Returns the conversion that names the file of the sized copy with the given conversion name.
     *
     * @param string $conversionName
     * @return Conversion
     */
    public static function conversion(string $conversionName): Conversion
    {
        return Conversion::create($conversionName)->format('webp');
    }

    /**
     * Returns the width and height of the copy of an image of the given size inside the given box.
     *
     * @param int $width
     * @param int $height
     * @param array{0: int, 1: int} $box
     * @return int[]
     */
    public static function copySize(int $width, int $height, array $box): array
    {
        $scale = min($box[0] / $width, $box[1] / $height);

        return [max(1, (int) round($width * $scale)), max(1, (int) round($height * $scale))];
    }

    /**
     * Determines whether images in the given model type's collection get sized copies.
     *
     * @param string $modelType
     * @param string $collectionName
     * @return bool
     */
    public static function supports(string $modelType, string $collectionName): bool
    {
        return self::boxesFor($collectionName) !== [] && $modelType !== (new User)->getMorphClass();
    }

    /**
     * Returns the boxes of the given collection that an image of the given size doesn't fit inside.
     *
     * @param int $width
     * @param int $height
     * @param string $collectionName
     * @return array<int, array{0: int, 1: int}>
     */
    public static function boxesSmallerThan(int $width, int $height, string $collectionName): array
    {
        return array_values(array_filter(self::boxesFor($collectionName), function (array $box) use ($width, $height) {
            return $width > $box[0] || $height > $box[1];
        }));
    }

    /**
     * Encodes a copy of the image at the given path inside each box it doesn't fit inside.
     *
     * @param string $filePath
     * @param string $collectionName
     * @return string[]
     */
    public function createCopies(string $filePath, string $collectionName): array
    {
        if (!in_array(File::getMimeType($filePath), ImageUploadTransformer::ENCODER_MIME_TYPES, true) || ImageUploadTransformer::isAnimated($filePath)) {
            return [];
        }

        $dimensions = getimagesize($filePath);

        if ($dimensions === false) {
            return [];
        }

        [$width, $height] = $dimensions;
        $copyPaths = [];

        foreach (self::boxesSmallerThan($width, $height, $collectionName) as $box) {
            [$copyWidth, $copyHeight] = self::copySize($width, $height, $box);
            $conversionName = self::conversionName($box);
            $copyPath = $filePath . '-' . $conversionName . '.webp';

            $encoding = Process::run(['cwebp', '-quiet', '-metadata', 'icc', '-resize', (string) $copyWidth, (string) $copyHeight, '-q', (string) self::COPY_QUALITIES[$collectionName], '-m', '6', '-sharp_yuv', $filePath, '-o', $copyPath]);

            if (!$encoding->successful() || !is_file($copyPath)) {
                Log::warning('Image size copy failed.', ['conversion' => $conversionName, 'error' => trim($encoding->errorOutput())]);

                @unlink($copyPath);

                continue;
            }

            $copyPaths[$conversionName] = $copyPath;
        }

        return $copyPaths;
    }

    /**
     * Uploads the given copies next to the media's file and records them as generated conversions.
     *
     * @param Media $media
     * @param string[] $copyPaths
     * @return void
     * @throws FileDoesNotExist
     */
    public function storeCopies(Media $media, array $copyPaths): void
    {
        if ($copyPaths === []) {
            return;
        }

        if (empty($media->conversions_disk)) {
            $media->conversions_disk = $media->disk;
        }

        try {
            foreach ($copyPaths as $conversionName => $copyPath) {
                app(Filesystem::class)->copyToMediaLibrary($copyPath, $media, 'conversions', self::conversion($conversionName)->getConversionFile($media));
                $media->markAsConversionGenerated($conversionName);
            }
        } finally {
            $media->save();

            self::deleteCopies($copyPaths);
        }
    }

    /**
     * Deletes the given local copies.
     *
     * @param string[] $copyPaths
     * @return void
     */
    public static function deleteCopies(array $copyPaths): void
    {
        foreach ($copyPaths as $copyPath) {
            @unlink($copyPath);
        }
    }
}
