<?php

namespace App\Observers;

use App\Enums\StaffActionKind;
use App\Enums\StaffLimit;
use App\Models\StaffAction;
use App\Models\Timeout;
use App\Models\User;
use App\Support\StaffRateLimit;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

class TimeoutObserver
{
    /**
     * Counts the timeout against its issuer's daily limit.
     *
     * @param Timeout $timeout
     *
     * @return void
     * @throws TooManyRequestsHttpException
     */
    public function creating(Timeout $timeout): void
    {
        $issuer = $timeout->issued_by_id === null ? null : User::find($timeout->issued_by_id);

        if ($issuer !== null) {
            StaffRateLimit::hit($issuer, StaffLimit::Timeouts);
        }
    }

    /**
     * Records the timeout being issued.
     *
     * @param Timeout $timeout
     *
     * @return void
     */
    public function created(Timeout $timeout): void
    {
        StaffAction::record(StaffActionKind::IssueTimeout, $timeout, $timeout->issued_by_id, [
            'user_id' => (int) $timeout->user_id,
        ]);
    }

    /**
     * Records the timeout being revoked.
     *
     * @param Timeout $timeout
     *
     * @return void
     */
    public function updated(Timeout $timeout): void
    {
        if (!$timeout->wasChanged('revoked_at') || $timeout->revoked_at === null) {
            return;
        }

        StaffAction::record(StaffActionKind::RevokeTimeout, $timeout, $timeout->revoked_by_id, [
            'user_id' => (int) $timeout->user_id,
        ]);
    }
}
