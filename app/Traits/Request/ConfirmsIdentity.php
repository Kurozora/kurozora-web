<?php

namespace App\Traits\Request;

use App\Helpers\AppleIdentityToken;
use App\Helpers\IdentityConfirmation;
use App\Models\User;
use Hash;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Validator;
use Laravel\Passkeys\Actions\VerifyPasskey;
use Laravel\Passkeys\Exceptions\InvalidPasskeyException;
use Laravel\Passkeys\Support\WebAuthn;
use Throwable;
use Webauthn\PublicKeyCredential;
use Webauthn\PublicKeyCredentialRequestOptions;

trait ConfirmsIdentity
{
    /**
     * The number of seconds a verified passkey credential stays usable.
     *
     * @var int
     */
    private const int PASSKEY_CONFIRMATION_LIFETIME_SECONDS = 5 * 60;

    /**
     * Returns the rules of the credential that confirms the user's identity.
     *
     * @return array
     */
    protected function identityRules(): array
    {
        return [
            'password' => ['bail', 'required_without_all:siwa_token,passkey', 'nullable', 'string'],
            'siwa_token' => ['bail', 'nullable', 'string'],
            'passkey' => ['bail', 'nullable', 'string'],
        ];
    }

    /**
     * Get the "after" validation callables for the request.
     *
     * @return array
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $user = $this->user();

                if ($this->filled('passkey')) {
                    $this->validatePasskey($validator, $user);
                } else if ($this->filled('siwa_token')) {
                    $this->validateAppleIdentityToken($validator, $user);
                } else if (!Hash::check($this->input('password'), $user->password)) {
                    $validator->errors()->add('password', __('This password does not match our records.'));
                }
            }
        ];
    }

    /**
     * Validates that the passkey credential belongs to the given user.
     *
     * @param Validator $validator
     * @param User      $user
     *
     * @return void
     */
    private function validatePasskey(Validator $validator, User $user): void
    {
        $confirmationKey = IdentityConfirmation::passkeyConfirmationCacheKey($user);
        $fingerprint = hash('sha256', $this->input('passkey'));

        if (Cache::get($confirmationKey) === $fingerprint) {
            return;
        }

        $serializedOptions = Cache::pull(IdentityConfirmation::passkeyOptionsCacheKey($user));

        if ($serializedOptions === null) {
            $validator->errors()->add('passkey', __('Passkey verification session expired. Please try again.'));
            return;
        }

        try {
            $credential = WebAuthn::fromJson($this->input('passkey'), PublicKeyCredential::class);
        } catch (Throwable) {
            $validator->errors()->add('passkey', __('Invalid credential format.'));
            return;
        }

        try {
            app(VerifyPasskey::class)($credential, WebAuthn::fromJson($serializedOptions, PublicKeyCredentialRequestOptions::class), $user);
        } catch (InvalidPasskeyException $exception) {
            $validator->errors()->add('passkey', $exception->getMessage());
            return;
        }

        Cache::put($confirmationKey, $fingerprint, now()->addSeconds(self::PASSKEY_CONFIRMATION_LIFETIME_SECONDS));
    }

    /**
     * Validates that the Apple identity token belongs to the given user.
     *
     * @param Validator $validator
     * @param User      $user
     *
     * @return void
     */
    private function validateAppleIdentityToken(Validator $validator, User $user): void
    {
        try {
            $subject = AppleIdentityToken::decode($this->input('siwa_token'))->sub ?? null;
        } catch (AuthenticationException) {
            $subject = null;
        }

        if (empty($user->siwa_id) || $subject !== $user->siwa_id) {
            $validator->errors()->add('siwa_token', __('This Apple Account isn’t linked to your Kurozora account.'));
        }
    }
}
