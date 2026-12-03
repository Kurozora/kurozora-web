<?php

namespace App\Extensions\Scramble;

use Dedoc\Scramble\Infer\Extensions\Event\PropertyFetchEvent;
use Dedoc\Scramble\Infer\Extensions\PropertyTypeExtension;
use Dedoc\Scramble\Infer\Services\ReferenceTypeResolver;
use Dedoc\Scramble\Support\Type\ObjectType;
use Dedoc\Scramble\Support\Type\Reference\MethodCallReferenceType;
use Dedoc\Scramble\Support\Type\Type;
use Dedoc\Scramble\Support\Type\Union;
use Illuminate\Notifications\DatabaseNotification;

class NotificationDataExtension implements PropertyTypeExtension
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
        return $type->isInstanceOf(DatabaseNotification::class);
    }

    /**
     * Get the type of a notification's `data` as any of the stored notification payloads.
     *
     * @param PropertyFetchEvent $event
     *
     * @return Type|null
     */
    public function getPropertyType(PropertyFetchEvent $event): ?Type
    {
        if ($event->getName() !== 'data') {
            return null;
        }

        $payloads = [];

        foreach (glob(app_path('Notifications/*.php')) as $file) {
            $notificationClass = 'App\\Notifications\\' . basename($file, '.php');

            if (! method_exists($notificationClass, 'toDatabase')) {
                continue;
            }

            $payloads[] = ReferenceTypeResolver::getInstance()->resolve(
                $event->scope,
                new MethodCallReferenceType(new ObjectType($notificationClass), 'toDatabase', []),
            );
        }

        return $payloads ? Union::wrap($payloads) : null;
    }
}
