<?php

namespace App\Extensions\Scramble;

use Dedoc\Scramble\Infer\Extensions\Event\FunctionCallEvent;
use Dedoc\Scramble\Infer\Extensions\Event\MethodCallEvent;
use Dedoc\Scramble\Infer\Extensions\FunctionReturnTypeExtension;
use Dedoc\Scramble\Infer\Extensions\MethodReturnTypeExtension;
use Dedoc\Scramble\Infer\Services\ReferenceTypeResolver;
use Dedoc\Scramble\Support\Type\ArrayItemType_;
use Dedoc\Scramble\Support\Type\ArrayType;
use Dedoc\Scramble\Support\Type\BooleanType;
use Dedoc\Scramble\Support\Type\FloatType;
use Dedoc\Scramble\Support\Type\FunctionType;
use Dedoc\Scramble\Support\Type\Generic;
use Dedoc\Scramble\Support\Type\IntegerType;
use Dedoc\Scramble\Support\Type\KeyedArrayType;
use Dedoc\Scramble\Support\Type\Literal\LiteralStringType;
use Dedoc\Scramble\Support\Type\NeverType;
use Dedoc\Scramble\Support\Type\NullType;
use Dedoc\Scramble\Support\Type\ObjectType;
use Dedoc\Scramble\Support\Type\Reference\CallableCallReferenceType;
use Dedoc\Scramble\Support\Type\Reference\PropertyFetchReferenceType;
use Dedoc\Scramble\Support\Type\StringType;
use Dedoc\Scramble\Support\Type\Type;
use Dedoc\Scramble\Support\Type\Union;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class CollectionExtension implements MethodReturnTypeExtension, FunctionReturnTypeExtension
{
    /**
     * The types a collection serializes without converting.
     *
     * @var array
     */
    private const SCALAR_TYPES = [
        StringType::class,
        IntegerType::class,
        FloatType::class,
        BooleanType::class,
        NullType::class,
    ];

    /**
     * The type attribute holding the keyed array a collection wraps.
     *
     * @var string
     */
    private const KEYED_ITEMS = 'keyedItems';

    /**
     * The methods that return a subset of the same items.
     *
     * @var array
     */
    private const FILTERING_METHODS = [
        'filter',
        'reject',
        'reverse',
        'sort',
        'sortBy',
        'sortByDesc',
        'take',
        'unique',
        'where',
        'whereIn',
        'whereNotIn',
        'whereNotNull',
        'whereNull',
    ];

    /**
     * Determine whether the extension handles the given type or function.
     *
     * @param ObjectType|string $type
     *
     * @return bool
     */
    public function shouldHandle(ObjectType|string $type): bool
    {
        return is_string($type) ? $type === 'collect' : $type->isInstanceOf(Collection::class);
    }

    /**
     * Get the type of a `collect()` call that is empty or wraps a keyed array.
     *
     * @param FunctionCallEvent $event
     *
     * @return Type|null
     */
    public function getFunctionReturnType(FunctionCallEvent $event): ?Type
    {
        if (! $event->arguments->all()) {
            return new Generic(Collection::class, [new IntegerType, new NeverType]);
        }

        $items = $event->getArg('value', 0);

        return $items instanceof KeyedArrayType && ! $items->isList ? $this->keyedCollection(Collection::class, $items) : null;
    }

    /**
     * Get the type of a collection method call that Scramble can't infer.
     *
     * @param MethodCallEvent $event
     *
     * @return Type|null
     */
    public function getMethodReturnType(MethodCallEvent $event): ?Type
    {
        $instance = $event->getInstance();

        if (! $instance instanceof Generic || count($instance->templateTypes) !== 2) {
            return null;
        }

        [$keyType, $valueType] = $instance->templateTypes;
        $keyedItems = $instance->getAttribute(self::KEYED_ITEMS);

        if (in_array($event->getName(), self::FILTERING_METHODS, true)) {
            return new Generic($instance->name, $instance->templateTypes);
        }

        return match ($event->getName()) {
            'all' => $keyedItems,
            'first', 'last' => $event->arguments->all() ? null : Union::wrap([$valueType, new NullType]),
            'values' => new Generic($instance->name, [new IntegerType, $valueType]),
            'map' => $this->mapType($event, $keyType, $valueType, $keyedItems),
            'flatMap' => $this->flatMapType($event, $keyType, $valueType),
            'pluck' => $this->pluckType($event, $valueType),
            'merge' => $this->mergeType($event, $valueType),
            'concat' => $this->concatType($event, $valueType),
            'toArray' => $this->isScalar($valueType) ? new ArrayType($valueType, $keyType) : null,
            default => null,
        };
    }

    /**
     * Get the type of mapping a collection's items through a callback.
     *
     * @param MethodCallEvent     $event
     * @param Type                $keyType
     * @param Type                $valueType
     * @param KeyedArrayType|null $keyedItems
     *
     * @return Type|null
     */
    private function mapType(MethodCallEvent $event, Type $keyType, Type $valueType, ?KeyedArrayType $keyedItems): ?Type
    {
        $callback = $event->getArg('callback', 0);

        if (! $callback instanceof FunctionType) {
            return null;
        }

        if ($keyedItems) {
            return $this->keyedCollection($event->getInstance()->name, new KeyedArrayType(array_map(
                fn (ArrayItemType_ $item) => new ArrayItemType_(
                    $item->key,
                    $this->callbackReturnType($event, $callback, $item->value, new LiteralStringType($item->key)),
                    $item->isOptional,
                ),
                $keyedItems->items,
            )));
        }

        $itemType = $this->callbackReturnType($event, $callback, $valueType, $keyType);
        $itemTypes = $itemType instanceof Union ? $itemType->types : [$itemType];
        $mapsToModels = collect($itemTypes)->every(fn (Type $type) => $type instanceof ObjectType && $type->isInstanceOf(Model::class));
        $instance = $event->getInstance();
        $collectionClass = $instance->isInstanceOf(EloquentCollection::class) && ! $mapsToModels ? Collection::class : $instance->name;

        return new Generic($collectionClass, [$keyType, $itemType]);
    }

    /**
     * Get the type of mapping a collection's items into lists and collapsing them.
     *
     * @param MethodCallEvent $event
     * @param Type            $keyType
     * @param Type            $valueType
     *
     * @return Type|null
     */
    private function flatMapType(MethodCallEvent $event, Type $keyType, Type $valueType): ?Type
    {
        $callback = $event->getArg('callback', 0);
        $itemType = $callback instanceof FunctionType
            ? $this->itemType($this->callbackReturnType($event, $callback, $valueType, $keyType))
            : null;

        return $itemType ? new Generic(Collection::class, [new IntegerType, $itemType]) : null;
    }

    /**
     * Get the type a callback returns for the given item.
     *
     * @param MethodCallEvent $event
     * @param FunctionType    $callback
     * @param Type            $valueType
     * @param Type            $keyType
     *
     * @return Type
     */
    private function callbackReturnType(MethodCallEvent $event, FunctionType $callback, Type $valueType, Type $keyType): Type
    {
        $arguments = $valueType instanceof NeverType ? [] : [$valueType, $keyType];

        return ReferenceTypeResolver::getInstance()->resolve(
            $event->scope,
            new CallableCallReferenceType($callback, $arguments),
        );
    }

    /**
     * Get a collection type that remembers the keyed array it holds.
     *
     * @param string         $collectionClass
     * @param KeyedArrayType $items
     *
     * @return Generic
     */
    private function keyedCollection(string $collectionClass, KeyedArrayType $items): Generic
    {
        $collection = new Generic($collectionClass, [
            Union::wrap(array_map(fn (ArrayItemType_ $item) => new LiteralStringType((string) $item->key), $items->items)),
            Union::wrap(array_map(fn (ArrayItemType_ $item) => $item->value, $items->items)),
        ]);
        $collection->setAttribute(self::KEYED_ITEMS, $items);

        return $collection;
    }

    /**
     * Get the type of appending items to a collection.
     *
     * @param MethodCallEvent $event
     * @param Type            $valueType
     *
     * @return Type|null
     */
    private function concatType(MethodCallEvent $event, Type $valueType): ?Type
    {
        $itemType = $this->itemType($event->getArg('source', 0));

        return $itemType ? new Generic($event->getInstance()->name, [new IntegerType, $this->appendedValueType($valueType, $itemType)]) : null;
    }

    /**
     * Get the value type of a collection after appending items to it.
     *
     * @param Type $valueType
     * @param Type $itemType
     *
     * @return Type
     */
    private function appendedValueType(Type $valueType, Type $itemType): Type
    {
        return $valueType instanceof NeverType ? $itemType : Union::wrap([$valueType, $itemType]);
    }

    /**
     * Get the type of plucking one attribute from a collection of models.
     *
     * @param MethodCallEvent $event
     * @param Type            $valueType
     *
     * @return Type|null
     */
    private function pluckType(MethodCallEvent $event, Type $valueType): ?Type
    {
        $column = $event->getArg('value', 0);

        if (! $column instanceof LiteralStringType || str_contains($column->value, '.') || ! $valueType instanceof ObjectType || ! $valueType->isInstanceOf(Model::class)) {
            return null;
        }

        $attributeType = ReferenceTypeResolver::getInstance()->resolve(
            $event->scope,
            new PropertyFetchReferenceType($valueType, $column->value),
        );

        return new Generic(Collection::class, [new IntegerType, $attributeType]);
    }

    /**
     * Get the type of merging items into a collection.
     *
     * @param MethodCallEvent $event
     * @param Type            $valueType
     *
     * @return Type|null
     */
    private function mergeType(MethodCallEvent $event, Type $valueType): ?Type
    {
        $itemType = $this->itemType($event->getArg('items', 0));

        if ($itemType === null) {
            return null;
        }

        return new Generic(Collection::class, [new IntegerType, $this->appendedValueType($valueType, $itemType)]);
    }

    /**
     * Get the value type of the items passed to a collection.
     *
     * @param Type $items
     *
     * @return Type|null
     */
    private function itemType(Type $items): ?Type
    {
        return match (true) {
            $items instanceof Generic && $items->isInstanceOf(Collection::class) && count($items->templateTypes) === 2 => $items->templateTypes[1],
            $items instanceof ArrayType => $items->value,
            $items instanceof KeyedArrayType => Union::wrap(array_map(fn (ArrayItemType_ $item) => $item->value, $items->items)),
            default => null,
        };
    }

    /**
     * Determine whether the given type only holds scalar values.
     *
     * @param Type $type
     *
     * @return bool
     */
    private function isScalar(Type $type): bool
    {
        $types = $type instanceof Union ? $type->types : [$type];

        foreach ($types as $alternative) {
            if (! collect(self::SCALAR_TYPES)->contains(fn (string $scalarType) => $alternative instanceof $scalarType)) {
                return false;
            }
        }

        return true;
    }
}
