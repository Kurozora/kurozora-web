<?php

namespace App\Traits\Web\Auth;

use Hash;
use Illuminate\Validation\ValidationException;

trait ConfirmsIdentity
{
    /**
     * The number of seconds an Apple confirmation stays usable.
     *
     * @var int
     */
    private const int APPLE_IDENTITY_CONFIRMATION_LIFETIME_SECONDS = 5 * 60;

    /**
     * Whether the user confirms it's them with Apple.
     *
     * @return bool
     */
    public function getConfirmsWithAppleProperty(): bool
    {
        return !empty(auth()->user()->siwa_id);
    }

    /**
     * Ensures the user confirmed it's them.
     *
     * @param string $password
     * @param string $errorKey
     *
     * @return void
     * @throws ValidationException
     */
    protected function ensureIdentityIsConfirmed(string $password, string $errorKey = 'password'): void
    {
        if ($this->confirmsWithApple) {
            $this->ensureAppleIdentityIsConfirmed($errorKey);
            return;
        }

        if (!Hash::check($password, auth()->user()->password)) {
            throw ValidationException::withMessages([
                $errorKey => [__('This password does not match our records.')],
            ]);
        }
    }

    /**
     * Ensures the user just confirmed it's them with their linked Apple Account.
     *
     * @param string $errorKey
     *
     * @return void
     * @throws ValidationException
     */
    private function ensureAppleIdentityIsConfirmed(string $errorKey): void
    {
        $confirmation = session()->pull('appleIdentityConfirmation');

        if ($confirmation === null || time() - $confirmation['confirmed_at'] > self::APPLE_IDENTITY_CONFIRMATION_LIFETIME_SECONDS) {
            throw ValidationException::withMessages([
                $errorKey => [__('Sign in with Apple to confirm it’s you.')],
            ]);
        }

        if ($confirmation['id'] !== auth()->user()->siwa_id) {
            throw ValidationException::withMessages([
                $errorKey => [__('This Apple Account isn’t linked to your Kurozora account.')],
            ]);
        }
    }
}
