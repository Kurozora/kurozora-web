<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\ConfirmEmailChange;
use App\Notifications\VerifyNewEmail;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;

class EmailChangeService
{
    /**
     * The address that sends a confirmation from the current email address.
     *
     * @var string
     */
    const string CurrentAddress = 'current';

    /**
     * The address that sends a confirmation from the new email address.
     *
     * @var string
     */
    const string NewAddress = 'new';

    /**
     * Starts changing the user's email address.
     *
     * @param User   $user
     * @param string $email
     *
     * @return void
     */
    public function request(User $user, string $email): void
    {
        Cache::put($this->cacheKey($user), [
            'email' => $email,
            'confirmed' => [],
        ], now()->addMinutes(Config::get('auth.verification.expire', 60)));

        URL::useOrigin(config('app.url'));

        $user->notify(new ConfirmEmailChange($email));
        Notification::route('mail', $email)
            ->notify(new VerifyNewEmail($user, $email));
    }

    /**
     * Returns the email address the user is changing to.
     *
     * @param User $user
     *
     * @return string|null
     */
    public function pendingEmail(User $user): ?string
    {
        return Cache::get($this->cacheKey($user))['email'] ?? null;
    }

    /**
     * Records a confirmation, and changes the email address once both addresses have confirmed it.
     *
     * @param User   $user
     * @param string $address
     * @param string $hash
     *
     * @return bool
     * @throws ValidationException
     */
    public function confirm(User $user, string $address, string $hash): bool
    {
        $emailChange = Cache::get($this->cacheKey($user));

        if ($emailChange === null || !hash_equals(sha1($emailChange['email']), $hash)) {
            throw ValidationException::withMessages([
                'email' => __('This link has expired. Change your email address again to get a new one.'),
            ]);
        }

        $emailChange['confirmed'] = array_values(array_unique([...$emailChange['confirmed'], $address]));

        if (count($emailChange['confirmed']) < 2) {
            Cache::put($this->cacheKey($user), $emailChange, now()->addMinutes(Config::get('auth.verification.expire', 60)));

            return false;
        }

        Cache::forget($this->cacheKey($user));

        if (User::where('email', $emailChange['email'])->whereKeyNot($user->id)->exists()) {
            throw ValidationException::withMessages([
                'email' => __('This email address is already used by another Kurozora account.'),
            ]);
        }

        $user->forceFill([
            'email' => $emailChange['email'],
            'email_verified_at' => now(),
            'email_suspended' => false,
        ])->save();

        return true;
    }

    /**
     * Returns the cache key of the user's pending email change.
     *
     * @param User $user
     *
     * @return string
     */
    protected function cacheKey(User $user): string
    {
        return 'email-change:' . $user->id;
    }
}
