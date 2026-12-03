<?php

namespace App\Extensions\Scramble;

use Dedoc\Scramble\Infer\Extensions\Event\MethodCallEvent;
use Dedoc\Scramble\Infer\Extensions\MethodReturnTypeExtension;
use Dedoc\Scramble\Support\Type\ObjectType;
use Dedoc\Scramble\Support\Type\Type;
use ReflectionClass;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionUnionType;

class VendorScalarReturnExtension implements MethodReturnTypeExtension
{
    /**
     * The native types a vendor method's declaration states exactly.
     *
     * @var array
     */
    private const SCALAR_TYPES = [
        'bool',
        'false',
        'float',
        'int',
        'null',
        'string',
        'true',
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
        return class_exists($type->name)
            && str_starts_with((string) (new ReflectionClass($type->name))->getFileName(), base_path('vendor') . DIRECTORY_SEPARATOR);
    }

    /**
     * Get the native scalar return type of a vendor method.
     *
     * @param MethodCallEvent $event
     *
     * @return Type|null
     */
    public function getMethodReturnType(MethodCallEvent $event): ?Type
    {
        $className = $event->getInstance()->name;

        if (! method_exists($className, $event->getName())) {
            return null;
        }

        $returnType = (new ReflectionMethod($className, $event->getName()))->getReturnType();
        $namedTypes = match (true) {
            $returnType instanceof ReflectionNamedType => [$returnType],
            $returnType instanceof ReflectionUnionType => $returnType->getTypes(),
            default => [],
        };

        foreach ($namedTypes as $namedType) {
            if (! $namedType instanceof ReflectionNamedType || ! in_array($namedType->getName(), self::SCALAR_TYPES, true)) {
                return null;
            }
        }

        return $namedTypes ? DeclaredTypes::parse((string) $returnType) : null;
    }
}
