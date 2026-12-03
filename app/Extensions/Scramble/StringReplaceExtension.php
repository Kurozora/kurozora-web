<?php

namespace App\Extensions\Scramble;

use Dedoc\Scramble\Infer\Extensions\Event\FunctionCallEvent;
use Dedoc\Scramble\Infer\Extensions\FunctionReturnTypeExtension;
use Dedoc\Scramble\Support\Type\ArrayType;
use Dedoc\Scramble\Support\Type\KeyedArrayType;
use Dedoc\Scramble\Support\Type\NullType;
use Dedoc\Scramble\Support\Type\StringType;
use Dedoc\Scramble\Support\Type\Type;
use Dedoc\Scramble\Support\Type\Union;

class StringReplaceExtension implements FunctionReturnTypeExtension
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
        return in_array($name, ['str_replace', 'str_ireplace'], true);
    }

    /**
     * Get the type of a replacement call by the type of its subject.
     *
     * @param FunctionCallEvent $event
     *
     * @return Type|null
     */
    public function getFunctionReturnType(FunctionCallEvent $event): ?Type
    {
        $subject = $event->getArg('subject', 2);
        $subjectTypes = $subject instanceof Union ? $subject->types : [$subject];
        $isArray = fn (Type $type) => $type instanceof ArrayType || $type instanceof KeyedArrayType;

        return match (true) {
            collect($subjectTypes)->every(fn (Type $type) => $type instanceof StringType || $type instanceof NullType) => new StringType,
            collect($subjectTypes)->every($isArray) => new ArrayType(new StringType),
            default => null,
        };
    }
}
