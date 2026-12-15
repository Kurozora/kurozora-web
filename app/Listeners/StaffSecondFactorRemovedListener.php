<?php

namespace App\Listeners;

use App\Events\TwoFactorAuthenticationDisabled;
use App\Models\User;
use App\Support\OwnerAlert;
use Laravel\Passkeys\Events\PasskeyDeleted;

class StaffSecondFactorRemovedListener
{
    /**
     * Handle a staff account turning off two-factor authentication.
     *
     * @param TwoFactorAuthenticationDisabled $event
     *
     * @return void
     */
    public function handleTwoFactorAuthenticationDisabled(TwoFactorAuthenticationDisabled $event): void
    {
        $this->alertOwner($event->user, 'Two-factor authentication');
    }

    /**
     * Handle a staff account deleting a passkey.
     *
     * @param PasskeyDeleted $event
     *
     * @return void
     */
    public function handlePasskeyDeleted(PasskeyDeleted $event): void
    {
        if ($event->user instanceof User) {
            $this->alertOwner($event->user, 'Passkey');
        }
    }

    /**
     * Alert the owner that a staff account removed a second factor.
     *
     * @param User   $user
     * @param string $secondFactor
     *
     * @return void
     */
    private function alertOwner(User $user, string $secondFactor): void
    {
        if (!$user->holdsUserRoles()) {
            return;
        }

        OwnerAlert::send('A staff account removed a second factor.', [
            'user' => $user->username . ' (ID: ' . $user->id . ')',
            'removed' => $secondFactor,
            'has_second_factor' => $user->hasStaffSecondFactor(),
        ]);
    }
}
