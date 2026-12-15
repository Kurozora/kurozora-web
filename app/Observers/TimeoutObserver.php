<?php

namespace App\Observers;

use App\Enums\StaffActionKind;
use App\Models\StaffAction;
use App\Models\Timeout;

class TimeoutObserver
{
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
