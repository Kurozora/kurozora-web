<?php

namespace App\Jobs;

use App\Enums\ChangeStatus;
use App\Models\Contribution;
use App\Models\ContributionChange;
use App\Services\ContributionService;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Updates the tiers of people whose unreviewed changes stood long enough to count this week.
 */
class RecomputeContributorTiers implements ShouldQueue, ShouldBeUniqueUntilProcessing
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Execute the job.
     *
     * @param ContributionService $contributionService
     *
     * @return void
     */
    public function handle(ContributionService $contributionService): void
    {
        $stoodBefore = now()->subDays(ContributionService::STOOD_AFTER_DAYS);

        Contribution::whereNotNull('user_id')
            ->whereNull('import_run_id')
            ->whereIn('id', ContributionChange::select('contribution_id')
                ->where('status', '=', ChangeStatus::Applied)
                ->whereNull('reviewed_by')
                ->whereNull('reverted_by_change_id')
                ->whereBetween('applied_at', [$stoodBefore->copy()->subWeek(), $stoodBefore]))
            ->distinct()
            ->pluck('user_id')
            ->each(fn (int $userID) => $contributionService->recomputeContributorTier($userID));
    }
}
