<?php

namespace App\Jobs;

use App\Enums\StaffActionKind;
use App\Enums\UserRole;
use App\Models\Contribution;
use App\Models\StaffAction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;

/**
 * Suspends the roles of staff who haven't taken a staff action in a while.
 */
class SuspendInactiveStaffRoles implements ShouldQueue, ShouldBeUniqueUntilProcessing
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The number of days without a staff action after which roles lapse.
     *
     * @var int
     */
    const int INACTIVE_DAYS = 180;

    /**
     * The date inactivity starts counting from.
     *
     * @var string
     */
    const string COUNTED_FROM = '2026-12-14';

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $cutoff = now()->subDays(self::INACTIVE_DAYS);

        if ($cutoff->lt(self::COUNTED_FROM)) {
            return;
        }

        $staff = User::where('role_flags', '<>', UserRole::None)
            ->whereNull('roles_suspended_at')
            ->get();

        foreach ($staff as $user) {
            if ($user->role_flags->hasFlag(UserRole::SuperAdmin)) {
                continue;
            }

            $lastActivityAt = $this->lastActivityAt($user);

            if ($lastActivityAt?->gte($cutoff)) {
                continue;
            }

            $user->suspendRoles([
                'last_activity_at' => $lastActivityAt?->toDateString(),
            ]);
        }
    }

    /**
     * The last time the user acted as staff or was given a role.
     *
     * @param User $user
     *
     * @return Carbon|null
     */
    private function lastActivityAt(User $user): ?Carbon
    {
        $lastActivityAt = collect([
            StaffAction::where('user_id', '=', $user->id)
                ->max('created_at'),
            StaffAction::where('subject_type', '=', $user->getMorphClass())
                ->where('subject_id', '=', $user->id)
                ->whereIn('action', [StaffActionKind::GrantRole, StaffActionKind::ReinstateRoles])
                ->max('created_at'),
            DB::table('action_events')
                ->where('user_id', '=', $user->id)
                ->max('created_at'),
            Contribution::where('user_id', '=', $user->id)
                ->max('created_at'),
        ])
            ->filter()
            ->max();

        return $lastActivityAt === null ? null : Carbon::parse($lastActivityAt);
    }
}
