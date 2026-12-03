<?php

namespace App\Extensions\Scramble;

use Dedoc\Scramble\Infer\Extensions\Event\MethodCallEvent;
use Dedoc\Scramble\Infer\Extensions\MethodReturnTypeExtension;
use Dedoc\Scramble\Support\Type\FunctionType;
use Dedoc\Scramble\Support\Type\ObjectType;
use Dedoc\Scramble\Support\Type\Type;
use Dedoc\Scramble\Support\Type\Union;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\MissingValue;

class ResourceResolveExtension implements MethodReturnTypeExtension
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
        return $type->isInstanceOf(JsonResource::class);
    }

    /**
     * Get the type of a resource's `resolve()` or `whenPivotLoaded()` call.
     *
     * @param MethodCallEvent $event
     *
     * @return Type|null
     */
    public function getMethodReturnType(MethodCallEvent $event): ?Type
    {
        return match ($event->getName()) {
            'resolve' => $event->getInstance(),
            'whenPivotLoaded' => Union::wrap([
                $this->value($event->getArg('value', 1)),
                $this->value($event->getArg('default', 2, new ObjectType(MissingValue::class))),
            ]),
            default => null,
        };
    }

    /**
     * Get the type a conditional value resolves to.
     *
     * @param Type $type
     *
     * @return Type
     */
    private function value(Type $type): Type
    {
        return $type instanceof FunctionType ? $type->getReturnType() : $type;
    }
}
