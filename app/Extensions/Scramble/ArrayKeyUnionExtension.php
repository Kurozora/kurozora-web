<?php

namespace App\Extensions\Scramble;

use Dedoc\Scramble\Infer\Extensions\ExpressionTypeInferExtension;
use Dedoc\Scramble\Infer\Scope\Scope;
use Dedoc\Scramble\Infer\Services\ReferenceTypeResolver;
use Dedoc\Scramble\Support\Type\ArrayItemType_;
use Dedoc\Scramble\Support\Type\KeyedArrayType;
use Dedoc\Scramble\Support\Type\Literal\LiteralStringType;
use Dedoc\Scramble\Support\Type\Type;
use Dedoc\Scramble\Support\Type\Union;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;

class ArrayKeyUnionExtension implements ExpressionTypeInferExtension
{
    /**
     * The most key combinations expanded before giving up.
     *
     * @var int
     */
    private const MAX_COMBINATIONS = 16;

    /**
     * Get the type of an array literal whose keys are unions of literal strings.
     *
     * @param Expr  $node
     * @param Scope $scope
     *
     * @return Type|null
     */
    public function getType(Expr $node, Scope $scope): ?Type
    {
        if (! $node instanceof Array_) {
            return null;
        }

        $combinations = [[]];
        $hasKeyUnion = false;

        foreach ($node->items as $item) {
            if ($item === null || $item->unpack || $item->key === null) {
                return null;
            }

            $keyType = ReferenceTypeResolver::getInstance()->resolve($scope, $scope->getType($item->key));
            $keys = $keyType instanceof Union ? $keyType->types : [$keyType];

            if (! collect($keys)->every(fn (Type $key) => $key instanceof LiteralStringType)) {
                return null;
            }

            $hasKeyUnion = $hasKeyUnion || count($keys) > 1;
            $valueType = $scope->getType($item->value);
            $nextCombinations = [];

            foreach ($combinations as $combination) {
                foreach ($keys as $key) {
                    $nextCombinations[] = [...$combination, new ArrayItemType_($key->value, $valueType)];
                }
            }

            if (count($nextCombinations) > self::MAX_COMBINATIONS) {
                return null;
            }

            $combinations = $nextCombinations;
        }

        return $hasKeyUnion
            ? Union::wrap(array_map(fn (array $items) => new KeyedArrayType($items), $combinations))
            : null;
    }
}
