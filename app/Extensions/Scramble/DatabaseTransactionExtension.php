<?php

namespace App\Extensions\Scramble;

use Dedoc\Scramble\Infer\Extensions\Event\StaticMethodCallEvent;
use Dedoc\Scramble\Infer\Extensions\StaticMethodReturnTypeExtension;
use Dedoc\Scramble\Support\Type\FunctionType;
use Dedoc\Scramble\Support\Type\Type;
use Illuminate\Support\Facades\DB;

class DatabaseTransactionExtension implements StaticMethodReturnTypeExtension
{
    /**
     * Determine whether the extension handles the given class.
     *
     * @param string $name
     *
     * @return bool
     */
    public function shouldHandle(string $name): bool
    {
        return $name === DB::class;
    }

    /**
     * Get the type a transaction returns from its callback.
     *
     * @param StaticMethodCallEvent $event
     *
     * @return Type|null
     */
    public function getStaticMethodReturnType(StaticMethodCallEvent $event): ?Type
    {
        $callback = $event->getArg('callback', 0);

        return $event->getName() === 'transaction' && $callback instanceof FunctionType ? $callback->getReturnType() : null;
    }
}
