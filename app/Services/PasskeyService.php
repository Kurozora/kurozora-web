<?php

namespace App\Services;

use Laravel\Passkeys\Actions\GenerateRegistrationOptions;
use Laravel\Passkeys\Passkeys;
use Webauthn\PublicKeyCredentialCreationOptions;
use Webauthn\PublicKeyCredentialRpEntity;
use Webauthn\PublicKeyCredentialUserEntity;

class PasskeyService
{
    /**
     * Returns the options for creating the first passkey of an account that doesn't exist yet.
     *
     * @param string $username
     * @param string $email
     *
     * @return PublicKeyCredentialCreationOptions
     */
    public function newAccountRegistrationOptions(string $username, string $email): PublicKeyCredentialCreationOptions
    {
        $generateRegistrationOptions = app(GenerateRegistrationOptions::class);

        return PublicKeyCredentialCreationOptions::create(
            rp: PublicKeyCredentialRpEntity::create(name: Passkeys::relyingPartyName(), id: Passkeys::relyingPartyId()),
            user: PublicKeyCredentialUserEntity::create(name: $email, id: bin2hex(random_bytes(32)), displayName: $username),
            challenge: random_bytes(32),
            pubKeyCredParams: $generateRegistrationOptions->supportedAlgorithms(),
            authenticatorSelection: $generateRegistrationOptions->authenticatorSelection(),
            attestation: PublicKeyCredentialCreationOptions::ATTESTATION_CONVEYANCE_PREFERENCE_NONE,
            timeout: Passkeys::timeout(),
        );
    }
}
