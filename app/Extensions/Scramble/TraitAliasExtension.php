<?php

namespace App\Extensions\Scramble;

use Dedoc\Scramble\Infer\DefinitionBuilders\FunctionLikeAstDefinitionBuilder;
use Dedoc\Scramble\Infer\Extensions\Event\MethodCallEvent;
use Dedoc\Scramble\Infer\Extensions\MethodReturnTypeExtension;
use Dedoc\Scramble\Infer\Reflector\ClassReflector;
use Dedoc\Scramble\Infer\Reflector\MethodReflector;
use Dedoc\Scramble\Infer\Services\FileNameResolver;
use Dedoc\Scramble\Scramble;
use Dedoc\Scramble\Support\Type\ObjectType;
use Dedoc\Scramble\Support\Type\Type;
use ReflectionClass;

class TraitAliasExtension implements MethodReturnTypeExtension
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
        return class_exists($type->name) && (new ReflectionClass($type->name))->getTraitAliases() !== [];
    }

    /**
     * Get the return type of a trait method called through its alias.
     *
     * @param MethodCallEvent $event
     *
     * @return Type|null
     */
    public function getMethodReturnType(MethodCallEvent $event): ?Type
    {
        $className = $event->getInstance()->name;
        $alias = $event->getName();
        $original = (new ReflectionClass($className))->getTraitAliases()[$alias] ?? null;

        if ($original === null) {
            return null;
        }

        [$traitName, $methodName] = explode('::', $original);
        $classDefinition = Scramble::infer()->analyzeClass($className);

        if (! ($classDefinition->methods[$alias] ?? null)?->isFullyAnalyzed()) {
            $classDefinition->methods[$alias] = (new FunctionLikeAstDefinitionBuilder(
                $alias,
                MethodReflector::make($traitName, $methodName)->getAstNode(),
                $event->scope->index,
                new FileNameResolver(ClassReflector::make($traitName)->getNameContext()),
                $classDefinition,
            ))->build();
        }

        return $classDefinition->getMethodDefinition($alias, $event->scope)?->type->getReturnType();
    }
}
