<?php

namespace App\Services;

use App\Enums\StaffActionKind;
use App\Models\StaffAction;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;

class ImpersonationService
{
    /**
     * The session key holding the owner who is impersonating.
     *
     * @var string
     */
    const string SESSION_KEY = 'impersonated_by';

    /**
     * The session key Nova used for the same purpose.
     *
     * @var string
     */
    const string NOVA_SESSION_KEY = 'nova_impersonated_by';

    /**
     * Whether the session is impersonating someone.
     *
     * @return bool
     */
    public function isImpersonating(): bool
    {
        return session()->has(self::SESSION_KEY) || session()->has(self::NOVA_SESSION_KEY);
    }

    /**
     * Sign the owner in as the user.
     *
     * @param User $owner
     * @param User $user
     *
     * @return void
     * @throws AuthorizationException
     */
    public function start(User $owner, User $user): void
    {
        if (!$owner->canImpersonate() || !$user->canBeImpersonated() || $user->is($owner) || $this->isImpersonating()) {
            throw new AuthorizationException(__('You can’t do this.'));
        }

        StaffAction::record(StaffActionKind::ImpersonateUser, $user, $owner);
        Auth::guard('web')->login($user);
        session()->put(self::SESSION_KEY, $owner->id);
    }

    /**
     * Sign the owner back in as themselves.
     *
     * @return void
     */
    public function stop(): void
    {
        $ownerID = session()->pull(self::SESSION_KEY) ?? session()->pull(self::NOVA_SESSION_KEY);
        $owner = $ownerID === null ? null : User::find($ownerID);

        if ($owner === null) {
            return;
        }

        Auth::guard('web')->login($owner);
    }
}
