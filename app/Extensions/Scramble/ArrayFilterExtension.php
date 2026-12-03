<?php

namespace App\Extensions\Scramble;

use Dedoc\Scramble\Infer\Extensions\Event\FunctionCallEvent;
use Dedoc\Scramble\Infer\Extensions\ExpressionTypeInferExtension;
use Dedoc\Scramble\Infer\Extensions\FunctionReturnTypeExtension;
use Dedoc\Scramble\Infer\Scope\Scope;
use Dedoc\Scramble\Infer\Services\ReferenceTypeResolver;
use Dedoc\Scramble\Support\Type\ArrayItemType_;
use Dedoc\Scramble\Support\Type\ArrayType;
use Dedoc\Scramble\Support\Type\KeyedArrayType;
use Dedoc\Scramble\Support\Type\NullType;
use Dedoc\Scramble\Support\Type\Type;
use Dedoc\Scramble\Support\Type\Union;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\BinaryOp\NotIdentical;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Name;

class ArrayFilterExtension implements FunctionReturnTypeExtension, ExpressionTypeInferExtension
{
    /**
     * Determine whether the extension handles the given function.
     *
     * @param string $name
     *
     * @return bool
     */
    public function shouldHandle(string $name): bool
    {
        return $name === 'array_filter';
    }

    /**
     * Get the type of an `array_filter()` call.
     *
     * @param FunctionCallEvent $event
     *
     * @return Type|null
     */
    public function getFunctionReturnType(FunctionCallEvent $event): ?Type
    {
        $hasCallback = count($event->arguments->all()) > 1;

        return $this->filtered($event->getArg('array', 0), removesNull: ! $hasCallback);
    }

    /**
     * Get the type of an `array_filter()` call whose callback only drops null values.
     *
     * @param Expr  $node
     * @param Scope $scope
     *
     * @return Type|null
     */
    public function getType(Expr $node, Scope $scope): ?Type
    {
        if (
            ! $node instanceof FuncCall
            || ! $node->name instanceof Name
            || $node->name->toLowerString() !== 'array_filter'
            || count($node->args) !== 2
            || ! $this->dropsOnlyNull($node->args[1]->value)
        ) {
            return null;
        }

        $arrayType = ReferenceTypeResolver::getInstance()->resolve($scope, $scope->getType($node->args[0]->value));

        return $this->filtered($arrayType, removesNull: true);
    }

    /**
     * Determine whether the given callback is a `$value !== null` arrow function.
     *
     * @param Expr $callback
     *
     * @return bool
     */
    private function dropsOnlyNull(Expr $callback): bool
    {
        if (! $callback instanceof ArrowFunction || count($callback->params) !== 1 || ! $callback->expr instanceof NotIdentical) {
            return false;
        }

        $parameterName = $callback->params[0]->var->name ?? null;
        $isParameter = fn (Expr $expr) => $expr instanceof Variable && $expr->name === $parameterName;
        $isNull = fn (Expr $expr) => $expr instanceof ConstFetch && $expr->name->toLowerString() === 'null';
        $left = $callback->expr->left;
        $right = $callback->expr->right;

        return ($isParameter($left) && $isNull($right)) || ($isNull($left) && $isParameter($right));
    }

    /**
     * Get the type of the given array with every item made optional.
     *
     * @param Type $type
     * @param bool $removesNull
     *
     * @return Type|null
     */
    private function filtered(Type $type, bool $removesNull): ?Type
    {
        if ($type instanceof Union) {
            $types = array_map(fn (Type $alternative) => $this->filtered($alternative, $removesNull), $type->types);

            return in_array(null, $types, true) ? null : Union::wrap($types);
        }

        if ($type instanceof ArrayType) {
            return $removesNull ? new ArrayType($this->withoutNull($type->value), $type->key) : $type;
        }

        if (! $type instanceof KeyedArrayType) {
            return null;
        }

        if ($type->isList) {
            $valueType = Union::wrap(array_map(fn (ArrayItemType_ $item) => $item->value, $type->items));

            return new ArrayType($removesNull ? $this->withoutNull($valueType) : $valueType);
        }

        return new KeyedArrayType(array_map(
            fn (ArrayItemType_ $item) => new ArrayItemType_($item->key, $removesNull ? $this->withoutNull($item->value) : $item->value, isOptional: true),
            $type->items,
        ));
    }

    /**
     * Get the given type without its null alternative.
     *
     * @param Type $type
     *
     * @return Type
     */
    private function withoutNull(Type $type): Type
    {
        if (! $type instanceof Union) {
            return $type;
        }

        return Union::wrap(array_values(array_filter($type->types, fn (Type $alternative) => ! $alternative instanceof NullType)));
    }
}
