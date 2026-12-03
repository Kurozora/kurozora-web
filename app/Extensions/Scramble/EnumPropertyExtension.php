<?php

namespace App\Extensions\Scramble;

use BenSampo\Enum\Enum;
use Dedoc\Scramble\Infer\Extensions\Event\MethodCallEvent;
use Dedoc\Scramble\Infer\Extensions\Event\PropertyFetchEvent;
use Dedoc\Scramble\Infer\Extensions\Event\StaticMethodCallEvent;
use Dedoc\Scramble\Infer\Extensions\MethodReturnTypeExtension;
use Dedoc\Scramble\Infer\Extensions\PropertyTypeExtension;
use Dedoc\Scramble\Infer\Extensions\StaticMethodReturnTypeExtension;
use Dedoc\Scramble\Support\Type\BooleanType;
use Dedoc\Scramble\Support\Type\Literal\LiteralStringType;
use Dedoc\Scramble\Support\Type\ObjectType;
use Dedoc\Scramble\Support\Type\StringType;
use Dedoc\Scramble\Support\Type\Type;
use Dedoc\Scramble\Support\Type\Union;
use ReflectionNamedType;
use ReflectionProperty;

class EnumPropertyExtension implements PropertyTypeExtension, MethodReturnTypeExtension, StaticMethodReturnTypeExtension
{
    /**
     * The enum methods that compare an instance against values.
     *
     * @var array
     */
    private const COMPARISON_METHODS = [
        'in',
        'is',
        'isNot',
        'notIn',
    ];

    /**
     * Determine whether the extension handles the given type or class.
     *
     * @param ObjectType|string $type
     *
     * @return bool
     */
    public function shouldHandle(ObjectType|string $type): bool
    {
        return is_string($type)
            ? is_subclass_of($type, Enum::class)
            : $type->isInstanceOf(Enum::class);
    }

    /**
     * Get the type of an enum instance created by its key.
     *
     * @param StaticMethodCallEvent $event
     *
     * @return Type|null
     */
    public function getStaticMethodReturnType(StaticMethodCallEvent $event): ?Type
    {
        /** @var class-string<Enum> $enumClass */
        $enumClass = $event->getCallee();

        return $enumClass::hasKey($event->getName()) ? new ObjectType($enumClass) : null;
    }

    /**
     * Get the type of an enum instance's property.
     *
     * @param PropertyFetchEvent $event
     *
     * @return Type|null
     */
    public function getPropertyType(PropertyFetchEvent $event): ?Type
    {
        /** @var class-string<Enum> $enumClass */
        $enumClass = $event->getInstance()->name;

        return match ($event->getName()) {
            'value' => new ObjectType($enumClass),
            'key' => Union::wrap(array_map(fn (string $key) => new LiteralStringType($key), $enumClass::getKeys())),
            'description' => new StringType,
            default => $this->declaredPropertyType($enumClass, $event->getName()),
        };
    }

    /**
     * Get the type of an enum instance's comparison method.
     *
     * @param MethodCallEvent $event
     *
     * @return Type|null
     */
    public function getMethodReturnType(MethodCallEvent $event): ?Type
    {
        return in_array($event->getName(), self::COMPARISON_METHODS, true) ? new BooleanType : null;
    }

    /**
     * Get the type of a scalar property declared on the enum class.
     *
     * @param class-string<Enum> $enumClass
     * @param string             $name
     *
     * @return Type|null
     */
    private function declaredPropertyType(string $enumClass, string $name): ?Type
    {
        if (! property_exists($enumClass, $name)) {
            return null;
        }

        $type = (new ReflectionProperty($enumClass, $name))->getType();

        if (! $type instanceof ReflectionNamedType || ! $type->isBuiltin()) {
            return null;
        }

        return DeclaredTypes::parse(($type->allowsNull() && $type->getName() !== 'mixed' ? '?' : '') . $type->getName());
    }
}
