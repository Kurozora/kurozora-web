<?php

namespace App\Extensions\Scramble;

use Dedoc\Scramble\Infer\Contracts\ArgumentTypeBag;
use Dedoc\Scramble\Infer\Extensions\Event\MethodCallEvent;
use Dedoc\Scramble\Infer\Extensions\Event\StaticMethodCallEvent;
use Dedoc\Scramble\Infer\Extensions\MethodReturnTypeExtension;
use Dedoc\Scramble\Infer\Extensions\StaticMethodReturnTypeExtension;
use Dedoc\Scramble\Support\Type\FunctionType;
use Dedoc\Scramble\Support\Type\ObjectType;
use Dedoc\Scramble\Support\Type\Type;
use Illuminate\Cache\CacheManager;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Facades\Cache;

class CacheRememberExtension implements MethodReturnTypeExtension, StaticMethodReturnTypeExtension
{
    /**
     * The position of the callback argument by remembering method.
     *
     * @var array
     */
    private const CALLBACK_POSITIONS = [
        'flexible' => 2,
        'remember' => 2,
        'rememberForever' => 1,
        'sear' => 1,
    ];

    /**
     * Determine whether the extension handles the given type or class.
     *
     * @param ObjectType|string $type
     *
     * @return bool
     */
    public function shouldHandle(ObjectType|string $type): bool
    {
        return is_string($type)
            ? $type === Cache::class
            : $type->isInstanceOf(Repository::class) || $type->isInstanceOf(CacheManager::class);
    }

    /**
     * Get the type of a cache repository's remembering call.
     *
     * @param MethodCallEvent $event
     *
     * @return Type|null
     */
    public function getMethodReturnType(MethodCallEvent $event): ?Type
    {
        return $this->callbackReturnType($event->getName(), $event->arguments);
    }

    /**
     * Get the type of the cache facade's remembering call.
     *
     * @param StaticMethodCallEvent $event
     *
     * @return Type|null
     */
    public function getStaticMethodReturnType(StaticMethodCallEvent $event): ?Type
    {
        return $this->callbackReturnType($event->getName(), $event->arguments);
    }

    /**
     * Get the return type of the callback a remembering method caches.
     *
     * @param string          $method
     * @param ArgumentTypeBag $arguments
     *
     * @return Type|null
     */
    private function callbackReturnType(string $method, ArgumentTypeBag $arguments): ?Type
    {
        if (! isset(self::CALLBACK_POSITIONS[$method])) {
            return null;
        }

        $callback = $arguments->get('callback', self::CALLBACK_POSITIONS[$method]);

        return $callback instanceof FunctionType ? $callback->getReturnType() : null;
    }
}
