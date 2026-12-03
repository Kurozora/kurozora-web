<?php

namespace App\Extensions\Scramble;

use Dedoc\Scramble\Extensions\TypeToSchemaExtension;
use Dedoc\Scramble\Support\Generator\Types\UnknownType as UnknownSchema;
use Dedoc\Scramble\Support\Type\MixedType;
use Dedoc\Scramble\Support\Type\NeverType;
use Dedoc\Scramble\Support\Type\Type;
use Dedoc\Scramble\Support\Type\UnknownType;
use Dedoc\Scramble\Support\Type\VoidType;

class UninferredTypeExtension extends TypeToSchemaExtension
{
    /**
     * The inferred types that mean Scramble couldn't type a value.
     *
     * @var array
     */
    private const UNINFERRED_TYPES = [
        MixedType::class,
        NeverType::class,
        UnknownType::class,
        VoidType::class,
    ];

    /**
     * Determine whether the extension handles the given type.
     *
     * @param Type $type
     *
     * @return bool
     */
    public function shouldHandle(Type $type): bool
    {
        return in_array($type::class, self::UNINFERRED_TYPES, true);
    }

    /**
     * Get the unknown schema that `--fail-on-unknown` rejects.
     *
     * @param Type $type
     *
     * @return UnknownSchema
     */
    public function toSchema(Type $type): UnknownSchema
    {
        return new UnknownSchema;
    }
}
