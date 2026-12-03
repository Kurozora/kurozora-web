<?php

namespace App\Extensions\Scramble;

use Dedoc\Scramble\Infer\Extensions\Event\MethodCallEvent;
use Dedoc\Scramble\Infer\Extensions\Event\PropertyFetchEvent;
use Dedoc\Scramble\Infer\Extensions\MethodReturnTypeExtension;
use Dedoc\Scramble\Infer\Extensions\PropertyTypeExtension;
use Dedoc\Scramble\Support\Type\ObjectType;
use Dedoc\Scramble\Support\Type\Type;

class DeclaredTypesExtension implements PropertyTypeExtension, MethodReturnTypeExtension
{
    /**
     * Determine whether the extension handles the given type.
     *
     * @param ObjectType $type
     *
     * @return bool
     */
    public function shouldHandle(ObjectType $type): bool
    {
        $classes = [...array_keys(DeclaredTypes::PROPERTIES), ...array_keys(DeclaredTypes::METHODS)];

        return collect($classes)->contains(fn (string $class) => $type->isInstanceOf($class));
    }

    /**
     * Get the declared read type of a property.
     *
     * @param PropertyFetchEvent $event
     *
     * @return Type|null
     */
    public function getPropertyType(PropertyFetchEvent $event): ?Type
    {
        return DeclaredTypes::forMember(DeclaredTypes::PROPERTIES, $event->getInstance(), $event->getName());
    }

    /**
     * Get the declared return type of a package method.
     *
     * @param MethodCallEvent $event
     *
     * @return Type|null
     */
    public function getMethodReturnType(MethodCallEvent $event): ?Type
    {
        return DeclaredTypes::forMember(DeclaredTypes::METHODS, $event->getInstance(), $event->getName());
    }
}
