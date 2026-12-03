<?php

namespace App\Extensions\Scramble;

use Dedoc\Scramble\Infer\Extensions\ExpressionTypeInferExtension;
use Dedoc\Scramble\Infer\Scope\Scope;
use Dedoc\Scramble\Infer\Services\ReferenceTypeResolver;
use Dedoc\Scramble\Support\Type\ArrayType;
use Dedoc\Scramble\Support\Type\KeyedArrayType;
use Dedoc\Scramble\Support\Type\MixedType;
use Dedoc\Scramble\Support\Type\NullType;
use Dedoc\Scramble\Support\Type\ObjectType;
use Dedoc\Scramble\Support\Type\StringType;
use Dedoc\Scramble\Support\Type\Type;
use Dedoc\Scramble\Support\Type\Union;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Cast\Object_;

class ObjectCastExtension implements ExpressionTypeInferExtension
{
    /**
     * Get the type of an `(object)` cast.
     *
     * @param Expr  $node
     * @param Scope $scope
     *
     * @return Type|null
     */
    public function getType(Expr $node, Scope $scope): ?Type
    {
        if (! $node instanceof Object_) {
            return null;
        }

        $castType = ReferenceTypeResolver::getInstance()->resolve($scope, $scope->getType($node->expr));
        $objectTypes = [];

        foreach ($castType instanceof Union ? $castType->types : [$castType] as $type) {
            $objectType = match (true) {
                $type instanceof NullType, $type instanceof KeyedArrayType && ! $type->items => false,
                $type instanceof KeyedArrayType && ! $type->isList, $type instanceof ObjectType => $type,
                $type instanceof ArrayType => new ArrayType($type->value, new StringType),
                default => null,
            };

            if ($objectType === null) {
                return null;
            }

            if ($objectType) {
                $objectTypes[] = $objectType;
            }
        }

        return $objectTypes ? Union::wrap($objectTypes) : new ArrayType(new MixedType, new StringType);
    }
}
