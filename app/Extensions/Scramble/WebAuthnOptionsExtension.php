<?php

namespace App\Extensions\Scramble;

use Dedoc\Scramble\Infer\Extensions\Event\StaticMethodCallEvent;
use Dedoc\Scramble\Infer\Extensions\StaticMethodReturnTypeExtension;
use Dedoc\Scramble\Support\Type\ObjectType;
use Dedoc\Scramble\Support\Type\Type;
use Laravel\Passkeys\Support\WebAuthn;

class WebAuthnOptionsExtension implements StaticMethodReturnTypeExtension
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
        return $name === WebAuthn::class;
    }

    /**
     * Get the browser format of the WebAuthn options passed to `toBrowserArray()`.
     *
     * @param StaticMethodCallEvent $event
     *
     * @return Type|null
     */
    public function getStaticMethodReturnType(StaticMethodCallEvent $event): ?Type
    {
        $options = $event->getArg('data', 0);

        if ($event->getName() !== 'toBrowserArray' || ! $options instanceof ObjectType) {
            return null;
        }

        foreach (DeclaredTypes::WEBAUTHN_OPTIONS as $optionsClass => $declaration) {
            if ($options->isInstanceOf($optionsClass)) {
                return DeclaredTypes::parse($declaration);
            }
        }

        return null;
    }
}
