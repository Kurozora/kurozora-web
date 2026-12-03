<?php

namespace App\Extensions\Scramble;

use Dedoc\Scramble\Infer\Extensions\Event\FunctionCallEvent;
use Dedoc\Scramble\Infer\Extensions\FunctionReturnTypeExtension;
use Dedoc\Scramble\Support\Type\ArrayType;
use Dedoc\Scramble\Support\Type\KeyedArrayType;
use Dedoc\Scramble\Support\Type\Type;
use Dedoc\Scramble\Support\Type\Union;

class ArrayMergeExtension implements FunctionReturnTypeExtension
{
    /**
     * The most argument combinations merged before giving up.
     *
     * @var int
     */
    private const MAX_COMBINATIONS = 64;

    /**
     * Determine whether the extension handles the given function.
     *
     * @param string $name
     *
     * @return bool
     */
    public function shouldHandle(string $name): bool
    {
        return $name === 'array_merge';
    }

    /**
     * Get the type of an `array_merge()` call whose arguments are unions or lists.
     *
     * @param FunctionCallEvent $event
     *
     * @return Type|null
     */
    public function getFunctionReturnType(FunctionCallEvent $event): ?Type
    {
        $combinations = [[]];

        foreach ($event->arguments->all() as $argument) {
            $alternatives = $argument instanceof Union ? $argument->types : [$argument];
            $nextCombinations = [];

            foreach ($combinations as $combination) {
                foreach ($alternatives as $alternative) {
                    $nextCombinations[] = [...$combination, $alternative];
                }
            }

            if (count($nextCombinations) > self::MAX_COMBINATIONS) {
                return null;
            }

            $combinations = $nextCombinations;
        }

        $results = [];

        foreach ($combinations as $combination) {
            if (! $merged = $this->merge($combination)) {
                return null;
            }

            $results[] = $merged;
        }

        return Union::wrap($results);
    }

    /**
     * Merge one combination of argument types.
     *
     * @param Type[] $types
     *
     * @return Type|null
     */
    private function merge(array $types): ?Type
    {
        $types = array_values(array_filter($types, fn (Type $type) => ! ($type instanceof KeyedArrayType && empty($type->items))));

        if (empty($types)) {
            return new KeyedArrayType;
        }

        $isList = fn (Type $type) => $type instanceof ArrayType || ($type instanceof KeyedArrayType && $type->isList);

        if (collect($types)->every($isList)) {
            $values = collect($types)->flatMap(fn (Type $type) => $type instanceof ArrayType
                ? [$type->value]
                : array_map(fn ($item) => $item->value, $type->items));

            return new ArrayType(Union::wrap($values->all()));
        }

        if (! collect($types)->every(fn (Type $type) => $type instanceof KeyedArrayType && ! $type->isList)) {
            return null;
        }

        $items = [];

        foreach ($types as $type) {
            foreach ($type->items as $item) {
                $items[$item->key] = $item;
            }
        }

        return new KeyedArrayType(array_values($items));
    }
}
