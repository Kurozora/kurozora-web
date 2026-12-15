<?php

namespace App\Support\Media;

use Illuminate\Support\Str;
use Log;
use Spatie\MediaLibrary\MediaCollections\Exceptions\FileDoesNotExist;
use Spatie\MediaLibrary\MediaCollections\Exceptions\FileIsTooBig;
use Spatie\MediaLibrary\MediaCollections\FileAdder;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\MediaLibrary\Support\RemoteFile;
use Throwable;

class ImageTransformingFileAdder extends FileAdder
{
    /**
     * The prefix of a collection holding images that wait to join the collection it names.
     *
     * @var string
     */
    const string STAGED_PREFIX = 'pending-';

    /**
     * The prefix of a collection holding images taken out of the collection it names.
     *
     * @var string
     */
    const string REMOVED_PREFIX = 'removed-';

    /**
     * Adds the pending file to the given collection as an optimized image.
     *
     * @param string $collectionName
     * @param string $diskName
     *
     * @return Media
     * @throws FileDoesNotExist
     * @throws FileIsTooBig
     */
    public function toMediaCollection(string $collectionName = 'default', string $diskName = ''): Media
    {
        $sizeGenerator = new ImageSizeGenerator;
        $copyPaths = [];
        $imageCollectionName = Str::after($collectionName, self::STAGED_PREFIX);

        if ($this->canTransform()) {
            (new ImageUploadTransformer)->transform($this->pathToFile, $imageCollectionName);
            $this->fileName = ImageUploadTransformer::fileNameForContents($this->fileName, $this->pathToFile);

            if (ImageUploadTransformer::isEligibleImage($this->pathToFile)) {
                $this->applyGeneratedImageAttributes();
            }

            if ($this->subject !== null && ImageSizeGenerator::supports($this->subject->getMorphClass(), $imageCollectionName)) {
                $copyPaths = $sizeGenerator->createCopies($this->pathToFile, $imageCollectionName);
            }
        }

        try {
            $media = parent::toMediaCollection($collectionName, $diskName);
        } catch (Throwable $throwable) {
            ImageSizeGenerator::deleteCopies($copyPaths);

            throw $throwable;
        }

        if (!$media->exists) {
            ImageSizeGenerator::deleteCopies($copyPaths);

            return $media;
        }

        try {
            $sizeGenerator->storeCopies($media, $copyPaths);
        } catch (Throwable $throwable) {
            Log::warning('Image size copies failed to upload.', ['media_id' => $media->id, 'error' => $throwable->getMessage()]);
        }

        return $media;
    }

    /**
     * Merges generated color and dimension custom properties into the pending custom properties.
     *
     * @return void
     */
    protected function applyGeneratedImageAttributes(): void
    {
        $attributeGenerator = new ImageAttributeGenerator;
        $colors = $attributeGenerator->colorsFor($this->pathToFile);
        $dimensions = $attributeGenerator->dimensionsFor($this->pathToFile);

        $this->customProperties = array_merge($colors, $dimensions, $this->customProperties);
    }

    /**
     * Determines whether the pending file is a local file eligible for transformation.
     *
     * @return bool
     */
    protected function canTransform(): bool
    {
        if ($this->file instanceof RemoteFile || $this->isInstanceOfTemporaryUploadModel($this->file)) {
            return false;
        }

        return is_file($this->pathToFile);
    }
}
