<?php

namespace App\Extensions\Scramble;

use Dedoc\Scramble\Infer\Extensions\Event\FunctionCallEvent;
use Dedoc\Scramble\Infer\Extensions\Event\MethodCallEvent;
use Dedoc\Scramble\Infer\Extensions\FunctionReturnTypeExtension;
use Dedoc\Scramble\Infer\Extensions\MethodReturnTypeExtension;
use Dedoc\Scramble\Scramble;
use Dedoc\Scramble\Support\Type\GenericClassStringType;
use Dedoc\Scramble\Support\Type\Literal\LiteralStringType;
use Dedoc\Scramble\Support\Type\NullType;
use Dedoc\Scramble\Support\Type\ObjectType;
use Dedoc\Scramble\Support\Type\Type;
use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Foundation\Application;

class ContainerExtension implements FunctionReturnTypeExtension, MethodReturnTypeExtension
{
    /**
     * Determine whether the extension handles the given function or type.
     *
     * @param ObjectType|string $type
     *
     * @return bool
     */
    public function shouldHandle(ObjectType|string $type): bool
    {
        return is_string($type)
            ? in_array($type, ['app', 'resolve'], true)
            : $type->isInstanceOf(Container::class);
    }

    /**
     * Get the type of the service the container resolves for a class name.
     *
     * @param FunctionCallEvent $event
     *
     * @return Type|null
     */
    public function getFunctionReturnType(FunctionCallEvent $event): ?Type
    {
        $abstract = $event->arguments->get('abstract', 0, new NullType);

        if ($abstract instanceof NullType) {
            return $event->getName() === 'app' ? new ObjectType(Application::class) : null;
        }

        return $this->classType($abstract);
    }

    /**
     * Get the type of the container calling an invokable class.
     *
     * @param MethodCallEvent $event
     *
     * @return Type|null
     */
    public function getMethodReturnType(MethodCallEvent $event): ?Type
    {
        $classType = $event->getName() === 'call' ? $this->classType($event->getArg('callback', 0)) : null;

        if (! $classType instanceof ObjectType || ! method_exists($classType->name, '__invoke')) {
            return null;
        }

        return Scramble::infer()->analyzeClass($classType->name)->getMethodDefinition('__invoke')?->type->getReturnType();
    }

    /**
     * Get the object type a class name argument refers to.
     *
     * @param Type $type
     *
     * @return ObjectType|null
     */
    private function classType(Type $type): ?ObjectType
    {
        return match (true) {
            $type instanceof GenericClassStringType && $type->type instanceof ObjectType => $type->type,
            $type instanceof LiteralStringType && (class_exists($type->value) || interface_exists($type->value)) => new ObjectType($type->value),
            default => null,
        };
    }
}
