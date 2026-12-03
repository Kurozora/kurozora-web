<?php

namespace App\Extensions\Scramble;

use App\Helpers\JSONResult;
use Dedoc\Scramble\Infer\Extensions\Event\StaticMethodCallEvent;
use Dedoc\Scramble\Infer\Extensions\StaticMethodReturnTypeExtension;
use Dedoc\Scramble\Support\Type\ArrayItemType_;
use Dedoc\Scramble\Support\Type\ArrayType;
use Dedoc\Scramble\Support\Type\BooleanType;
use Dedoc\Scramble\Support\Type\Generic;
use Dedoc\Scramble\Support\Type\IntegerType;
use Dedoc\Scramble\Support\Type\KeyedArrayType;
use Dedoc\Scramble\Support\Type\Literal\LiteralBooleanType;
use Dedoc\Scramble\Support\Type\Literal\LiteralIntegerType;
use Dedoc\Scramble\Support\Type\StringType;
use Dedoc\Scramble\Support\Type\Type;
use Illuminate\Http\JsonResponse;

class JSONResultExtension implements StaticMethodReturnTypeExtension
{
    /**
     * Determine whether the extension handles the given class.
     *
     * @param string $name
     *
     * @return bool
     */
    public function shouldHandle(string $name): bool
    {
        return $name === JSONResult::class;
    }

    /**
     * Get the response type of a `JSONResult::success()` call.
     *
     * @param StaticMethodCallEvent $event
     *
     * @return Type|null
     */
    public function getStaticMethodReturnType(StaticMethodCallEvent $event): ?Type
    {
        if ($event->getName() !== 'success') {
            return null;
        }

        $data = $event->getArg('data', 0, new KeyedArrayType);
        $includesMetaData = $event->getArg('includeMetaData', 1, new LiteralBooleanType(true));

        $body = match (true) {
            $includesMetaData instanceof LiteralBooleanType && ! $includesMetaData->getValue() => $data,
            $data instanceof KeyedArrayType => new KeyedArrayType([
                new ArrayItemType_('meta', self::metaType()),
                ...$data->items,
            ]),
            default => $data,
        };

        return new Generic(JsonResponse::class, [$body, new LiteralIntegerType(200), new ArrayType]);
    }

    /**
     * The `meta` object of every response.
     *
     * @return KeyedArrayType
     */
    public static function metaType(): KeyedArrayType
    {
        return new KeyedArrayType([
            new ArrayItemType_('version', new StringType),
            new ArrayItemType_('minimumAppVersion', new StringType),
            new ArrayItemType_('isMaintenanceModeEnabled', new BooleanType),
        ]);
    }

    /**
     * The body of every error response.
     *
     * @return KeyedArrayType
     */
    public static function errorBodyType(): KeyedArrayType
    {
        $errorType = new KeyedArrayType([
            new ArrayItemType_('id', new IntegerType),
            new ArrayItemType_('status', new IntegerType),
            new ArrayItemType_('title', new StringType),
            new ArrayItemType_('detail', new StringType),
        ]);

        return new KeyedArrayType([
            new ArrayItemType_('meta', self::metaType()),
            new ArrayItemType_('errors', new ArrayType($errorType)),
        ]);
    }
}
