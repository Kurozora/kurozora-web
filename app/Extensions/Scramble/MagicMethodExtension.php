<?php

namespace App\Extensions\Scramble;

use Dedoc\Scramble\Infer\Extensions\Event\MethodCallEvent;
use Dedoc\Scramble\Infer\Extensions\MethodReturnTypeExtension;
use Dedoc\Scramble\Infer\Services\FileNameResolver;
use Dedoc\Scramble\PhpDoc\PhpDocTypeHelper;
use Dedoc\Scramble\PhpDoc\PhpDocTypeWalker;
use Dedoc\Scramble\PhpDoc\ResolveFqnPhpDocTypeVisitor;
use Dedoc\Scramble\Support\PhpDoc;
use Dedoc\Scramble\Support\Type\ObjectType;
use Dedoc\Scramble\Support\Type\Type;
use PHPStan\PhpDocParser\Ast\Type\IdentifierTypeNode;
use PHPStan\PhpDocParser\Ast\Type\ThisTypeNode;
use ReflectionClass;

class MagicMethodExtension implements MethodReturnTypeExtension
{
    /**
     * The `@method` return types by class and method name.
     *
     * @var array
     */
    private array $methodTags = [];

    /**
     * Determine whether the extension handles the given type.
     *
     * @param ObjectType $type
     *
     * @return bool
     */
    public function shouldHandle(ObjectType $type): bool
    {
        return class_exists($type->name) && method_exists($type->name, '__call');
    }

    /**
     * Get the return type a class documents for one of its magic methods.
     *
     * @param MethodCallEvent $event
     *
     * @return Type|null
     */
    public function getMethodReturnType(MethodCallEvent $event): ?Type
    {
        $className = $event->getInstance()->name;
        $name = $event->getName();

        if (method_exists($className, $name)) {
            return null;
        }

        $returnType = $this->methodTags($className)[strtolower($name)] ?? null;

        return match (true) {
            $returnType === null => null,
            $returnType instanceof ThisTypeNode,
            $returnType instanceof IdentifierTypeNode && in_array($returnType->name, ['static', 'self'], true) => $event->getInstance(),
            default => PhpDocTypeHelper::toType($returnType),
        };
    }

    /**
     * Get the `@method` return type nodes of the given class and its ancestors.
     *
     * @param string $className
     *
     * @return array
     */
    private function methodTags(string $className): array
    {
        if (isset($this->methodTags[$className])) {
            return $this->methodTags[$className];
        }

        $this->methodTags[$className] = [];

        foreach ([$className, ...class_parents($className), ...class_implements($className)] as $declaringClass) {
            $reflection = new ReflectionClass($declaringClass);

            if (! $docComment = $reflection->getDocComment()) {
                continue;
            }

            $nameResolver = FileNameResolver::createForFile($reflection->getFileName());

            foreach (PhpDoc::parse($docComment)->getMethodTagValues() as $tag) {
                if ($tag->isStatic || ! $tag->returnType || isset($this->methodTags[$className][strtolower($tag->methodName)])) {
                    continue;
                }

                PhpDocTypeWalker::traverse($tag->returnType, [new ResolveFqnPhpDocTypeVisitor($nameResolver)]);
                $this->methodTags[$className][strtolower($tag->methodName)] = $tag->returnType;
            }
        }

        return $this->methodTags[$className];
    }
}
