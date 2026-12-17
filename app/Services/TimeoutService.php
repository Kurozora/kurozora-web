<?php

namespace App\Services;

use App\Enums\TimeoutDuration;
use App\Models\Timeout;
use App\Models\User;
use App\Notifications\UserTimedOut;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class TimeoutService
{
    /**
     * Put a user in a timeout.
     *
     * @param User        $user
     * @param User        $issuer
     * @param int         $duration
     * @param int         $reasonKey
     * @param string|null $note
     *
     * @return Timeout
     */
    public function issue(User $user, User $issuer, int $duration, int $reasonKey, ?string $note = null): Timeout
    {
        $isPermanent = $duration === TimeoutDuration::Permanent;
        $newExpiresAt = TimeoutDuration::expiresAtFor($duration);

        $timeout = DB::transaction(function () use ($user, $issuer, $note, $reasonKey, &$isPermanent, &$newExpiresAt) {
            $previousTimeout = $user->timeouts()
                ->active()
                ->lockForUpdate()
                ->latest('id')
                ->first();

            if ($previousTimeout !== null) {
                if ($previousTimeout->is_permanent) {
                    $isPermanent = true;
                    $newExpiresAt = null;
                } else if (!$isPermanent && $previousTimeout->expires_at !== null && $newExpiresAt !== null && $previousTimeout->expires_at->greaterThan($newExpiresAt)) {
                    $newExpiresAt = $previousTimeout->expires_at->toImmutable();
                }

                $previousTimeout->update([
                    'revoked_at' => Carbon::now(),
                    'revoked_by_id' => $issuer->id,
                ]);
            }

            return $user->timeouts()->create([
                'issued_by_id' => $issuer->id,
                'reason_key' => $reasonKey,
                'note' => $note,
                'is_permanent' => $isPermanent,
                'expires_at' => $isPermanent ? null : $newExpiresAt,
            ]);
        });

        $user->notify(new UserTimedOut($timeout));

        return $timeout;
    }

    /**
     * End the user's active timeout.
     *
     * @param User $user
     * @param User $revoker
     *
     * @return bool Whether the user had a timeout to end.
     */
    public function revoke(User $user, User $revoker): bool
    {
        return DB::transaction(function () use ($user, $revoker) {
            $activeTimeout = $user->timeouts()
                ->active()
                ->lockForUpdate()
                ->latest('id')
                ->first();

            if ($activeTimeout === null) {
                return false;
            }

            $activeTimeout->update([
                'revoked_at' => Carbon::now(),
                'revoked_by_id' => $revoker->id,
            ]);

            return true;
        });
    }
}
