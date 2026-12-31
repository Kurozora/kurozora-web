<?php

namespace App\Models;

use App\Support\Media\ImageSizeGenerator;
use App\Support\Media\ImageTransformingFileAdder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
use Kiritokatklian\LaravelColorPalette\ColorSpace;
use Spatie\MediaLibrary\MediaCollections\Models\Media as MediaLibrary;
use Spatie\MediaLibrary\Support\UrlGenerator\UrlGeneratorFactory;

class Media extends MediaLibrary
{
    // Table name
    const string TABLE_NAME = 'media';
    protected $table = self::TABLE_NAME;

    /**
     * Bootstrap the model and its traits.
     *
     * @return void
     */
    protected static function boot(): void
    {
        parent::boot();

        static::saving(function (Media $model) {
            if ($model->hasCustomProperty('width')) {
                $width = (int) $model->custom_properties['width'];
                $model->setCustomProperty('width', $width);
            }

            if ($model->hasCustomProperty('height')) {
                $height = (int) $model->custom_properties['height'];
                $model->setCustomProperty('height', $height);
            }
        });
    }

    public function temporaryUpload(): BelongsTo
    {
        return $this->belongsTo(MediaTemporaryUpload::class);
    }

    /**
     * Returns the CSS `object-position` value to use when this media is rendered with `object-fit: cover` inside a 1:1 (square) container such as a circular avatar.
     *
     * Mirrors the iOS `CircularImageView.applyFocalPointCrop()` math: the visible window is anchored on the focal point but clamped so the crop never exposes transparent gutters at the image's edges. CSS `object-position` percentages are interpreted against the image's overflow, not against the source image directly, so a translation step is required for the two platforms to crop identically. Falls back to `center` when focal data or dimensions are missing.
     *
     * @return string
     */
    public function objectPositionStyle(): string
    {
        $focalX = $this->getCustomProperty('focal_x');
        $focalY = $this->getCustomProperty('focal_y');
        $width = $this->getCustomProperty('width');
        $height = $this->getCustomProperty('height');

        if ($focalX === null || $focalY === null || !$width || !$height) {
            return 'center';
        }

        $imageAspect = $width / $height;

        if ($imageAspect < 1) {
            $halfWindow = $imageAspect / 2;
            $clampedY = max($halfWindow, min(1 - $halfWindow, $focalY));
            $yPercent = ($clampedY - $halfWindow) / (1 - $imageAspect) * 100;

            return sprintf('50%% %.4f%%', $yPercent);
        }

        if ($imageAspect > 1) {
            $halfWindow = 1 / (2 * $imageAspect);
            $clampedX = max($halfWindow, min(1 - $halfWindow, $focalX));
            $xPercent = ($clampedX - $halfWindow) / (1 - 1 / $imageAspect) * 100;

            return sprintf('%.4f%% 50%%', $xPercent);
        }

        return 'center';
    }

    /**
     * Returns the disk path of the image's smallest sized copy.
     *
     * @return string
     */
    public function smallestCopyPath(): string
    {
        $urlGenerator = UrlGeneratorFactory::createForMedia($this);

        foreach (ImageSizeGenerator::boxesFor($this->collection_name) as $box) {
            $conversionName = ImageSizeGenerator::conversionName($box);

            if ($this->hasGeneratedConversion($conversionName)) {
                return $urlGenerator
                    ->setConversion(ImageSizeGenerator::conversion($conversionName))
                    ->getPathRelativeToRoot();
            }
        }

        return $urlGenerator->getPathRelativeToRoot();
    }

    /**
     * Returns the address of the image's smallest sized copy.
     *
     * @return string
     */
    public function smallestCopyUrl(): string
    {
        $urlGenerator = UrlGeneratorFactory::createForMedia($this);
        $collectionName = Str::after(Str::after($this->collection_name, ImageTransformingFileAdder::STAGED_PREFIX), ImageTransformingFileAdder::REMOVED_PREFIX);

        foreach (ImageSizeGenerator::boxesFor($collectionName) as $box) {
            $conversionName = ImageSizeGenerator::conversionName($box);

            if ($this->hasGeneratedConversion($conversionName)) {
                return $urlGenerator
                    ->setConversion(ImageSizeGenerator::conversion($conversionName))
                    ->getUrl();
            }
        }

        return $urlGenerator->getUrl();
    }

    /**
     * Returns the disk of the image's smallest sized copy.
     *
     * @return string
     */
    public function smallestCopyDisk(): string
    {
        foreach (ImageSizeGenerator::boxesFor($this->collection_name) as $box) {
            if ($this->hasGeneratedConversion(ImageSizeGenerator::conversionName($box))) {
                return $this->conversions_disk ?: $this->disk;
            }
        }

        return $this->disk;
    }

    /**
     * Returns the `srcset` of the image and its sized copies.
     *
     * @param string|null $fullUrl
     *
     * @return ?string
     */
    public function srcset(?string $fullUrl = null): ?string
    {
        static $conversions = [];

        $width = (int) $this->getCustomProperty('width');
        $height = (int) $this->getCustomProperty('height');

        if ($width <= 0 || $height <= 0) {
            return null;
        }

        $sources = [];
        $urlGenerator = null;

        foreach (ImageSizeGenerator::boxesFor($this->collection_name) as $box) {
            $conversionName = ImageSizeGenerator::conversionName($box);

            if ($this->hasGeneratedConversion($conversionName)) {
                $urlGenerator ??= UrlGeneratorFactory::createForMedia($this);
                $conversions[$conversionName] ??= ImageSizeGenerator::conversion($conversionName);
                $copyURL = $urlGenerator->setConversion($conversions[$conversionName])
                    ->getUrl();
                $sources[] = $copyURL . ' ' . ImageSizeGenerator::copySize($width, $height, $box)[0] . 'w';
            }
        }

        if ($sources === []) {
            return null;
        }

        $sources[] = ($fullUrl ?? $this->getFullUrl()) . ' ' . $width . 'w';

        return implode(', ', $sources);
    }

    /**
     * Returns the CSS color of the given color custom property in the image's color space.
     *
     * @param string $property
     *
     * @return ?string
     */
    public function cssColor(string $property): ?string
    {
        return self::cssColorIn($this->getCustomProperty($property), (int) $this->getCustomProperty('color_space'));
    }

    /**
     * Returns the CSS color of the given hex color in a color space.
     *
     * @param string|null $color
     * @param int         $colorSpaceValue
     *
     * @return ?string
     */
    public static function cssColorIn(?string $color, int $colorSpaceValue): ?string
    {
        if ($color === null) {
            return null;
        }

        $colorSpace = match (ColorSpace::tryFrom($colorSpaceValue)) {
            ColorSpace::DisplayP3 => 'display-p3',
            ColorSpace::AdobeRGB => 'a98-rgb',
            ColorSpace::ProPhotoRGB => 'prophoto-rgb',
            ColorSpace::Rec2020 => 'rec2020',
            default => null,
        };

        if ($colorSpace === null) {
            return $color;
        }

        [$red, $green, $blue] = sscanf($color, '#%02x%02x%02x');

        return sprintf('color(%s %.4f %.4f %.4f)', $colorSpace, $red / 255, $green / 255, $blue / 255);
    }

    /**
     * Returns the CSS declarations of the given color custom property with a hex fallback.
     *
     * @param string $cssProperty
     * @param string $property
     * @param string $format
     *
     * @return ?string
     */
    public function cssColorDeclarations(string $cssProperty, string $property, string $format = '%s'): ?string
    {
        $color = $this->getCustomProperty($property);

        if ($color === null) {
            return null;
        }

        $declarations = $cssProperty . ': ' . sprintf($format, $color) . ';';
        $cssColor = $this->cssColor($property);

        if ($cssColor !== $color) {
            $declarations .= ' ' . $cssProperty . ': ' . sprintf($format, $cssColor) . ';';
        }

        return $declarations;
    }
}
