<?php

namespace App\Traits\Web\Auth;

use App\Helpers\IdentityConfirmation;
use App\Models\User;
use Hash;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;

trait ConfirmsIdentity
{
    /**
     * The number of seconds a passkey or Apple confirmation stays usable.
     *
     * @var int
     */
    private const int IDENTITY_CONFIRMATION_LIFETIME_SECONDS = 5 * 60;

    /**
     * The user who confirms it's them.
     *
     * @return User
     */
    protected function identityUser(): User
    {
        return auth()->user();
    }

    /**
     * The methods the user can confirm it's them with.
     *
     * @return string[]
     */
    #[Computed]
    public function identityMethods(): array
    {
        return IdentityConfirmation::methods($this->identityUser());
    }

    /**
     * The method the user confirms it's them with by default.
     *
     * @return string
     */
    #[Computed]
    public function identityMethod(): string
    {
        return IdentityConfirmation::defaultMethod($this->identityMethods);
    }

    /**
     * Ensures the user confirmed it's them, and remembers the method they used.
     *
     * @param string $password
     * @param string $errorKey
     *
     * @return void
     * @throws ValidationException
     */
    protected function ensureIdentityIsConfirmed(string $password, string $errorKey = 'password'): void
    {
        $method = match (true) {
            $this->passkeyIdentityIsConfirmed() => 'passkey',
            $this->appleIdentityIsConfirmed($errorKey) => 'apple',
            $password !== '' && Hash::check($password, $this->identityUser()->password) => 'password',
            default => throw ValidationException::withMessages([
                $errorKey => [__('This password does not match our records.')],
            ]),
        };

        IdentityConfirmation::remember($method);
    }

    /**
     * Whether the user just confirmed it's them with one of their passkeys.
     *
     * @return bool
     */
    private function passkeyIdentityIsConfirmed(): bool
    {
        $confirmation = session()->pull('passkeyIdentityConfirmation');

        return $this->identityConfirmationIsRecent($confirmation) && ($confirmation['user_id'] ?? null) === $this->identityUser()->id;
    }

    /**
     * Whether the user just confirmed it's them with their linked Apple Account.
     *
     * @param string $errorKey
     *
     * @return bool
     * @throws ValidationException
     */
    private function appleIdentityIsConfirmed(string $errorKey): bool
    {
        $confirmation = session()->pull('appleIdentityConfirmation');

        if (!$this->identityConfirmationIsRecent($confirmation)) {
            return false;
        }

        if ($confirmation['id'] !== $this->identityUser()->siwa_id) {
            throw ValidationException::withMessages([
                $errorKey => [__('This Apple Account isn’t linked to your Kurozora account.')],
            ]);
        }

        return true;
    }

    /**
     * Whether the given passkey or Apple confirmation is still usable.
     *
     * @param array|null $confirmation
     *
     * @return bool
     */
    private function identityConfirmationIsRecent(?array $confirmation): bool
    {
        return $confirmation !== null && time() - $confirmation['confirmed_at'] <= self::IDENTITY_CONFIRMATION_LIFETIME_SECONDS;
    }
}
