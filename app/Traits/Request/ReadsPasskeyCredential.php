<?php

namespace App\Traits\Request;

use Illuminate\Validation\ValidationException;
use Laravel\Passkeys\Support\WebAuthn;
use Throwable;
use Webauthn\PublicKeyCredential;

trait ReadsPasskeyCredential
{
    /**
     * The passkey credential sent with the request.
     *
     * @var PublicKeyCredential|null $passkeyCredential
     */
    private ?PublicKeyCredential $passkeyCredential = null;

    /**
     * Returns the rules of the passkey credential.
     *
     * @return array
     */
    protected function credentialRules(): array
    {
        return [
            'credential' => ['bail', 'required', 'string'],
        ];
    }

    /**
     * Returns the passkey credential sent with the request.
     *
     * @return PublicKeyCredential
     * @throws ValidationException
     */
    public function credential(): PublicKeyCredential
    {
        try {
            return $this->passkeyCredential ??= WebAuthn::fromJson($this->input('credential'), PublicKeyCredential::class);
        } catch (Throwable) {
            throw ValidationException::withMessages([
                'credential' => __('Invalid credential format.'),
            ]);
        }
    }
}
