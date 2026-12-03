<?php

namespace App\Extensions\Scramble;

use Dedoc\Scramble\Infer\Extensions\Event\FunctionCallEvent;
use Dedoc\Scramble\Infer\Extensions\Event\MethodCallEvent;
use Dedoc\Scramble\Infer\Extensions\FunctionReturnTypeExtension;
use Dedoc\Scramble\Infer\Extensions\MethodReturnTypeExtension;
use Dedoc\Scramble\Support\Type\NullType;
use Dedoc\Scramble\Support\Type\ObjectType;
use Dedoc\Scramble\Support\Type\Type;
use Dedoc\Scramble\Support\Type\Union;
use Illuminate\Auth\AuthManager;
use Illuminate\Contracts\Auth\Factory;
use Illuminate\Contracts\Auth\Guard;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Http\Request;

class AuthUserExtension implements MethodReturnTypeExtension, FunctionReturnTypeExtension
{
    /**
     * The classes whose `user()` returns the signed-in user.
     *
     * @var array
     */
    private const AUTH_CLASSES = [
        AuthManager::class,
        Factory::class,
        Guard::class,
        Request::class,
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
        if (is_string($type)) {
            return $type === 'auth';
        }

        return collect(self::AUTH_CLASSES)->contains(fn (string $class) => $type->isInstanceOf($class));
    }

    /**
     * Get the type of the signed-in user.
     *
     * @param MethodCallEvent $event
     *
     * @return Type|null
     */
    public function getMethodReturnType(MethodCallEvent $event): ?Type
    {
        if ($event->getName() !== 'user') {
            return null;
        }

        return Union::wrap([new ObjectType(config('auth.providers.users.model')), new NullType]);
    }

    /**
     * Get the type of the `auth()` helper.
     *
     * @param FunctionCallEvent $event
     *
     * @return Type|null
     */
    public function getFunctionReturnType(FunctionCallEvent $event): ?Type
    {
        return $event->arguments->all()
            ? new ObjectType(StatefulGuard::class)
            : new ObjectType(Factory::class);
    }
}
