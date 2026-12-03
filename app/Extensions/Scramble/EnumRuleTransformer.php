<?php

namespace App\Extensions\Scramble;

use BenSampo\Enum\Enum;
use BenSampo\Enum\Rules\EnumValue;
use Dedoc\Scramble\Contracts\RuleTransformer;
use Dedoc\Scramble\Support\Generator\Types\ArrayType;
use Dedoc\Scramble\Support\Generator\Types\Type;
use Dedoc\Scramble\Support\Generator\TypeTransformer;
use Dedoc\Scramble\Support\RuleTransforming\NormalizedRule;
use Dedoc\Scramble\Support\RuleTransforming\RuleTransformerContext;
use Dedoc\Scramble\Support\Type\ObjectType;

class EnumRuleTransformer implements RuleTransformer
{
    /**
     * The transformer that turns inferred types into schemas.
     *
     * @var TypeTransformer
     */
    protected TypeTransformer $openApiTransformer;

    /**
     * Create a new enum rule transformer instance.
     *
     * @param TypeTransformer $openApiTransformer
     */
    public function __construct(TypeTransformer $openApiTransformer)
    {
        $this->openApiTransformer = $openApiTransformer;
    }

    /**
     * Determine whether the transformer handles the given rule.
     *
     * @param NormalizedRule $rule
     *
     * @return bool
     */
    public function shouldHandle(NormalizedRule $rule): bool
    {
        return $rule->is('enum_value') || $rule->instanceOf(EnumValue::class);
    }

    /**
     * Get the schema of a parameter validated against an enum's values.
     *
     * @param Type                   $previous
     * @param NormalizedRule         $rule
     * @param RuleTransformerContext $context
     *
     * @return Type
     */
    public function toSchema(Type $previous, NormalizedRule $rule, RuleTransformerContext $context): Type
    {
        $enumClass = $rule->is('enum_value')
            ? ($rule->getParameters()[0] ?? null)
            : $rule->properties()->string('enumClass');

        if ($enumClass === null || ! is_a($enumClass, Enum::class, true)) {
            return $previous;
        }

        $enumType = $this->openApiTransformer->transform(new ObjectType($enumClass));

        if ($previous instanceof ArrayType) {
            $previous->items = $this->preserveNullability($enumType, $previous->items);

            return $previous;
        }

        return $this->preserveNullability($enumType, $previous);
    }

    /**
     * Make the enum schema nullable when the previous rules allowed null.
     *
     * @param Type $enumType
     * @param Type $previous
     *
     * @return Type
     */
    private function preserveNullability(Type $enumType, Type $previous): Type
    {
        if ($previous->nullable) {
            $enumType->nullable(true);
        }

        return $enumType;
    }
}
