<?php

namespace App\Extensions\Scramble;

use Carbon\CarbonInterface;
use Dedoc\Scramble\Infer\Extensions\Event\StaticMethodCallEvent;
use Dedoc\Scramble\Infer\Extensions\StaticMethodReturnTypeExtension;
use Dedoc\Scramble\Support\Type\ObjectType;
use Dedoc\Scramble\Support\Type\Type;

class CarbonFactoryExtension implements StaticMethodReturnTypeExtension
{
    /**
     * The static methods that create an instance of the class they're called on.
     *
     * @var array
     */
    private const FACTORY_METHODS = [
        'createFromFormat',
        'createFromTimestamp',
        'createFromTimestampMs',
        'parse',
    ];

    /**
     * Determine whether the extension handles the given class.
     *
     * @param string $name
     *
     * @return bool
     */
    public function shouldHandle(string $name): bool
    {
        return is_a($name, CarbonInterface::class, true);
    }

    /**
     * Get the instance type a Carbon factory method creates.
     *
     * @param StaticMethodCallEvent $event
     *
     * @return Type|null
     */
    public function getStaticMethodReturnType(StaticMethodCallEvent $event): ?Type
    {
        return in_array($event->getName(), self::FACTORY_METHODS, true) ? new ObjectType($event->getCallee()) : null;
    }
}
