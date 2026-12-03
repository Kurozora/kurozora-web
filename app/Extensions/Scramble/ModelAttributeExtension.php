<?php

namespace App\Extensions\Scramble;

use BenSampo\Enum\Enum;
use Dedoc\Scramble\Infer\Extensions\Event\MethodCallEvent;
use Dedoc\Scramble\Infer\Extensions\Event\PropertyFetchEvent;
use Dedoc\Scramble\Infer\Extensions\MethodReturnTypeExtension;
use Dedoc\Scramble\Infer\Extensions\PropertyTypeExtension;
use Dedoc\Scramble\Infer\Services\FileNameResolver;
use Dedoc\Scramble\Infer\Services\ReferenceTypeResolver;
use Dedoc\Scramble\PhpDoc\PhpDocTypeHelper;
use Dedoc\Scramble\Scramble;
use Dedoc\Scramble\Support\InferExtensions\ModelCollectionTypeResolver;
use Dedoc\Scramble\Support\PhpDoc;
use Dedoc\Scramble\Support\Type\ArrayItemType_;
use Dedoc\Scramble\Support\Type\Generic;
use Dedoc\Scramble\Support\Type\IntegerType;
use Dedoc\Scramble\Support\Type\KeyedArrayType;
use Dedoc\Scramble\Support\Type\Literal\LiteralStringType;
use Dedoc\Scramble\Support\Type\NullType;
use Dedoc\Scramble\Support\Type\ObjectType;
use Dedoc\Scramble\Support\Type\Reference\PropertyFetchReferenceType;
use Dedoc\Scramble\Support\Type\Type;
use Dedoc\Scramble\Support\Type\Union;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Str;
use ReflectionClass;
use ReflectionMethod;
use ReflectionNamedType;

class ModelAttributeExtension implements PropertyTypeExtension, MethodReturnTypeExtension
{
    /**
     * The casts and default properties by model class.
     *
     * @var array
     */
    private array $modelDetails = [];

    /**
     * The related model class of each to-many relationship by model class.
     *
     * @var array
     */
    private array $relatedModels = [];

    /**
     * The attribute types documented by package ancestors by model class.
     *
     * @var array
     */
    private array $inheritedProperties = [];

    /**
     * Determine whether the extension handles the given type.
     *
     * @param ObjectType $type
     *
     * @return bool
     */
    public function shouldHandle(ObjectType $type): bool
    {
        return $type->isInstanceOf(Model::class);
    }

    /**
     * Get the type of a model attribute or relationship that Scramble can't infer.
     *
     * @param PropertyFetchEvent $event
     *
     * @return Type|null
     */
    public function getPropertyType(PropertyFetchEvent $event): ?Type
    {
        $modelClass = $event->getInstance()->name;
        $name = $event->getName();
        [$casts, $defaults] = $this->modelDetails($modelClass);
        $cast = $casts[$name] ?? null;

        if (is_string($cast) && is_subclass_of($cast, Enum::class)) {
            return new ObjectType($cast);
        }

        if (str_ends_with($name, '_count') && method_exists($modelClass, Str::camel(Str::beforeLast($name, '_count')))) {
            return new IntegerType;
        }

        if ($relationType = $this->manyRelationType($modelClass, $name)) {
            return $relationType;
        }

        if (! in_array($name, $defaults['translatedAttributes'] ?? [], true)) {
            return $this->inheritedPropertyType($modelClass, $name);
        }

        $translationClass = $defaults['translationModel'] ?? $modelClass . config('translatable.translation_suffix', 'Translation');

        return Union::wrap([$this->attributeType($event->scope, $translationClass, $name), new NullType]);
    }

    /**
     * Get the type a package model documents for an attribute its subclass inherits.
     *
     * @param string $modelClass
     * @param string $name
     *
     * @return Type|null
     */
    private function inheritedPropertyType(string $modelClass, string $name): ?Type
    {
        if (! isset($this->inheritedProperties[$modelClass])) {
            $this->inheritedProperties[$modelClass] = [];

            for ($parent = get_parent_class($modelClass); $parent && $parent !== Model::class; $parent = get_parent_class($parent)) {
                $reflection = new ReflectionClass($parent);
                $phpDoc = PhpDoc::parse($reflection->getDocComment() ?: '/** */', FileNameResolver::createForFile($reflection->getFileName()));

                foreach ([...$phpDoc->getPropertyTagValues(), ...$phpDoc->getPropertyReadTagValues()] as $tag) {
                    $this->inheritedProperties[$modelClass][ltrim($tag->propertyName, '$')] ??= PhpDocTypeHelper::toType($tag->type);
                }
            }
        }

        $type = $this->inheritedProperties[$modelClass][$name] ?? null;

        return $type ? clone $type : null;
    }

    /**
     * Get the type of a model's `only()` call or relationship method.
     *
     * @param MethodCallEvent $event
     *
     * @return Type|null
     */
    public function getMethodReturnType(MethodCallEvent $event): ?Type
    {
        return $event->getName() === 'only' ? $this->onlyType($event) : $this->relationMethodType($event);
    }

    /**
     * Get the relationship type whose related model inference left unbound.
     *
     * @param MethodCallEvent $event
     *
     * @return Type|null
     */
    private function relationMethodType(MethodCallEvent $event): ?Type
    {
        $modelClass = $event->getInstance()->name;

        if (! $relatedClass = $this->relatedModel($modelClass, $event->getName())) {
            return null;
        }

        $relationType = Scramble::infer()->analyzeClass($modelClass)->getMethodDefinition($event->getName())?->type->getReturnType();

        if (! $relationType instanceof Generic || ($relationType->templateTypes[0] ?? null) instanceof ObjectType) {
            return null;
        }

        return new Generic($relationType->name, [new ObjectType($relatedClass), ...array_slice($relationType->templateTypes, 1)]);
    }

    /**
     * Get the type of a model's `only()` call with literal attribute names.
     *
     * @param MethodCallEvent $event
     *
     * @return Type|null
     */
    private function onlyType(MethodCallEvent $event): ?Type
    {
        $attributes = $event->getArg('attributes', 0);

        if (! $attributes instanceof KeyedArrayType || ! $attributes->isList) {
            return null;
        }

        $items = [];

        foreach ($attributes->items as $attribute) {
            if (! $attribute->value instanceof LiteralStringType) {
                return null;
            }

            $items[] = new ArrayItemType_(
                $attribute->value->value,
                $this->attributeType($event->scope, $event->getInstance()->name, $attribute->value->value),
            );
        }

        return new KeyedArrayType($items);
    }

    /**
     * Get the collection type of a to-many relationship.
     *
     * @param string $modelClass
     * @param string $name
     *
     * @return Type|null
     */
    private function manyRelationType(string $modelClass, string $name): ?Type
    {
        $relatedClass = $this->relatedModel($modelClass, $name);
        $relationClass = $relatedClass ? (string) (new ReflectionMethod($modelClass, $name))->getReturnType() : '';

        return str_contains(class_basename($relationClass), 'Many')
            ? new Generic(ModelCollectionTypeResolver::resolveClass($relatedClass), [new IntegerType, new ObjectType($relatedClass)])
            : null;
    }

    /**
     * Get the related model class of the given relationship method.
     *
     * @param string $modelClass
     * @param string $name
     *
     * @return string|null
     */
    private function relatedModel(string $modelClass, string $name): ?string
    {
        if (array_key_exists($name, $this->relatedModels[$modelClass] ?? [])) {
            return $this->relatedModels[$modelClass][$name];
        }

        $method = method_exists($modelClass, $name) ? new ReflectionMethod($modelClass, $name) : null;
        $declaredType = $method?->getReturnType();
        $isRelation = $declaredType instanceof ReflectionNamedType
            && is_subclass_of($declaredType->getName(), Relation::class)
            && $method->getNumberOfRequiredParameters() === 0;

        return $this->relatedModels[$modelClass][$name] = $isRelation
            ? rescue(fn () => get_class($method->invoke(new $modelClass)->getRelated()), report: false)
            : null;
    }

    /**
     * Get the casts and default properties of the given model class.
     *
     * @param string $modelClass
     *
     * @return array
     */
    private function modelDetails(string $modelClass): array
    {
        if (! isset($this->modelDetails[$modelClass])) {
            $reflection = new ReflectionClass($modelClass);
            $casts = $reflection->isInstantiable() ? $reflection->newInstance()->getCasts() : [];
            $this->modelDetails[$modelClass] = [$casts, $reflection->getDefaultProperties()];
        }

        return $this->modelDetails[$modelClass];
    }

    /**
     * Get the type of the given attribute on a model class.
     *
     * @param mixed  $scope
     * @param string $modelClass
     * @param string $attribute
     *
     * @return Type
     */
    private function attributeType(mixed $scope, string $modelClass, string $attribute): Type
    {
        return ReferenceTypeResolver::getInstance()->resolve(
            $scope,
            new PropertyFetchReferenceType(new ObjectType($modelClass), $attribute),
        );
    }
}
