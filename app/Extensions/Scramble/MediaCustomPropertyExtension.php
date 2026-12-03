<?php

namespace App\Extensions\Scramble;

use Dedoc\Scramble\Infer\Extensions\Event\MethodCallEvent;
use Dedoc\Scramble\Infer\Extensions\MethodReturnTypeExtension;
use Dedoc\Scramble\Support\Type\FloatType;
use Dedoc\Scramble\Support\Type\IntegerType;
use Dedoc\Scramble\Support\Type\Literal\LiteralStringType;
use Dedoc\Scramble\Support\Type\NullType;
use Dedoc\Scramble\Support\Type\ObjectType;
use Dedoc\Scramble\Support\Type\StringType;
use Dedoc\Scramble\Support\Type\Type;
use Dedoc\Scramble\Support\Type\Union;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class MediaCustomPropertyExtension implements MethodReturnTypeExtension
{
    /**
     * The type of each custom property stored on media.
     *
     * @var array
     */
    private const PROPERTY_TYPES = [
        'width' => IntegerType::class,
        'height' => IntegerType::class,
        'background_color' => StringType::class,
        'text_color_1' => StringType::class,
        'text_color_2' => StringType::class,
        'text_color_3' => StringType::class,
        'text_color_4' => StringType::class,
        'color_space' => IntegerType::class,
        'focal_x' => FloatType::class,
        'focal_y' => FloatType::class,
    ];

    /**
     * Determine whether the extension handles the given type.
     *
     * @param ObjectType $type
     *
     * @return bool
     */
    public function shouldHandle(ObjectType $type): bool
    {
        return $type->isInstanceOf(Media::class);
    }

    /**
     * Get the nullable type of a known custom property.
     *
     * @param MethodCallEvent $event
     *
     * @return Type|null
     */
    public function getMethodReturnType(MethodCallEvent $event): ?Type
    {
        $property = $event->getArg('propertyName', 0);

        if ($event->getName() !== 'getCustomProperty' || ! $property instanceof LiteralStringType) {
            return null;
        }

        $typeClass = self::PROPERTY_TYPES[$property->value] ?? null;

        return $typeClass ? Union::wrap([new $typeClass, new NullType]) : null;
    }
}
