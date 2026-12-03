<?php

namespace App\Extensions\Scramble;

use Closure;
use Dedoc\Scramble\Infer\Extensions\Event\MethodCallEvent;
use Dedoc\Scramble\Infer\Extensions\MethodReturnTypeExtension;
use Dedoc\Scramble\Support\Type\ObjectType;
use Dedoc\Scramble\Support\Type\Type;
use ReflectionFunction;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionProperty;

class MacroExtension implements MethodReturnTypeExtension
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
        return class_exists($type->name)
            && ($this->hasStaticMethod($type->name, 'hasGlobalMacro') || $this->hasStaticMethod($type->name, 'hasMacro'));
    }

    /**
     * Get the declared return type of a macro.
     *
     * @param MethodCallEvent $event
     *
     * @return Type|null
     */
    public function getMethodReturnType(MethodCallEvent $event): ?Type
    {
        $instance = $event->getInstance();
        $macro = $this->macro($instance->name, $event->getName());
        $returnType = $macro instanceof Closure ? (new ReflectionFunction($macro))->getReturnType() : null;

        if ($returnType === null) {
            return null;
        }

        $returnsClass = $returnType instanceof ReflectionNamedType && ! $returnType->isBuiltin();
        $returnsReceiver = in_array((string) $returnType, ['self', 'static'], true) || ($returnsClass && $instance->isInstanceOf($returnType->getName()));

        return $returnsReceiver ? $instance : DeclaredTypes::parse((string) $returnType);
    }

    /**
     * Get the closure registered as the given macro.
     *
     * @param string $className
     * @param string $name
     *
     * @return mixed
     */
    private function macro(string $className, string $name): mixed
    {
        if ($this->hasStaticMethod($className, 'hasGlobalMacro')) {
            return $className::hasGlobalMacro($name) ? (new ReflectionProperty($className, 'macros'))->getValue()[$name] ?? null : null;
        }

        if (! $className::hasMacro($name)) {
            return null;
        }

        return method_exists($className, 'getMacro')
            ? $className::getMacro($name)
            : (new ReflectionProperty($className, 'macros'))->getValue()[$name] ?? null;
    }

    /**
     * Determine whether the given class has the given static method.
     *
     * @param string $className
     * @param string $method
     *
     * @return bool
     */
    private function hasStaticMethod(string $className, string $method): bool
    {
        return method_exists($className, $method) && (new ReflectionMethod($className, $method))->isStatic();
    }
}
