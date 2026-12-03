<?php

namespace App\Extensions\Scramble;

use BenSampo\Enum\Enum;
use Dedoc\Scramble\Extensions\TypeToSchemaExtension;
use Dedoc\Scramble\Support\Generator\ClassBasedReference;
use Dedoc\Scramble\Support\Generator\Reference;
use Dedoc\Scramble\Support\Generator\Types\IntegerType;
use Dedoc\Scramble\Support\Generator\Types\StringType;
use Dedoc\Scramble\Support\Generator\Types\Type as OpenApiType;
use Dedoc\Scramble\Support\Type\ObjectType;
use Dedoc\Scramble\Support\Type\Type;

class EnumToSchemaExtension extends TypeToSchemaExtension
{
    /**
     * Determine whether the extension handles the given type.
     *
     * @param Type $type
     *
     * @return bool
     */
    public function shouldHandle(Type $type): bool
    {
        return $type instanceof ObjectType && $type->isInstanceOf(Enum::class);
    }

    /**
     * Get the schema listing every value of the enum with its description.
     *
     * @param Type $type
     *
     * @return OpenApiType
     */
    public function toSchema(Type $type): OpenApiType
    {
        /** @var class-string<Enum> $enumClass */
        $enumClass = $type->name;
        $values = $enumClass::getValues();
        $schema = collect($values)->every(fn ($value) => is_int($value)) ? new IntegerType : new StringType;
        $description = collect($values)
            ->map(fn ($value) => '- `' . $value . '` = ' . $enumClass::getDescription($value))
            ->implode("\n");

        return $schema->enum($values)->setDescription($description);
    }

    /**
     * Get the reusable component reference of the enum.
     *
     * @param ObjectType $type
     *
     * @return Reference
     */
    public function reference(ObjectType $type): Reference
    {
        return ClassBasedReference::create('schemas', $type->name, $this->components);
    }
}
