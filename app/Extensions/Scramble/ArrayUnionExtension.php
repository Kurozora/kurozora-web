<?php

namespace App\Extensions\Scramble;

use Dedoc\Scramble\Infer\Extensions\ExpressionTypeInferExtension;
use Dedoc\Scramble\Infer\Scope\Scope;
use Dedoc\Scramble\Support\Type\ArrayType;
use Dedoc\Scramble\Support\Type\CallableStringType;
use Dedoc\Scramble\Support\Type\KeyedArrayType;
use Dedoc\Scramble\Support\Type\Reference\CallableCallReferenceType;
use Dedoc\Scramble\Support\Type\Type;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\BinaryOp\Plus;

class ArrayUnionExtension implements ExpressionTypeInferExtension
{
    /**
     * Get the type of an array union.
     *
     * @param Expr  $node
     * @param Scope $scope
     *
     * @return Type|null
     */
    public function getType(Expr $node, Scope $scope): ?Type
    {
        if (! $node instanceof Plus) {
            return null;
        }

        $left = $scope->getType($node->left);
        $right = $scope->getType($node->right);
        $isArray = fn (Type $type) => $type instanceof KeyedArrayType || $type instanceof ArrayType;

        if (! $isArray($left) && ! $isArray($right)) {
            return null;
        }

        return new CallableCallReferenceType(new CallableStringType('array_merge'), [$right, $left]);
    }
}
