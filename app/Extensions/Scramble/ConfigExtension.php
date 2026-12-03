<?php

namespace App\Extensions\Scramble;

use Dedoc\Scramble\Infer\Extensions\Event\FunctionCallEvent;
use Dedoc\Scramble\Infer\Extensions\FunctionReturnTypeExtension;
use Dedoc\Scramble\Support\Type\BooleanType;
use Dedoc\Scramble\Support\Type\FloatType;
use Dedoc\Scramble\Support\Type\IntegerType;
use Dedoc\Scramble\Support\Type\Literal\LiteralStringType;
use Dedoc\Scramble\Support\Type\NullType;
use Dedoc\Scramble\Support\Type\StringType;
use Dedoc\Scramble\Support\Type\Type;
use Dedoc\Scramble\Support\Type\Union;

class ConfigExtension implements FunctionReturnTypeExtension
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
        return $name === 'config';
    }

    /**
     * Get the nullable type of a scalar configuration value.
     *
     * @param FunctionCallEvent $event
     *
     * @return Type|null
     */
    public function getFunctionReturnType(FunctionCallEvent $event): ?Type
    {
        $key = $event->getArg('key', 0);

        if (! $key instanceof LiteralStringType) {
            return null;
        }

        $valueType = match (true) {
            is_string(config($key->value)) => new StringType,
            is_int(config($key->value)) => new IntegerType,
            is_float(config($key->value)) => new FloatType,
            is_bool(config($key->value)) => new BooleanType,
            default => null,
        };

        return $valueType ? Union::wrap([$valueType, new NullType]) : null;
    }
}
