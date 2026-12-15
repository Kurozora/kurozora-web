<?php

namespace App\Jobs;

use App\Services\ContributionService;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Closes the changes people suggested that nobody reviewed within a month.
 */
class ExpirePendingChanges implements ShouldQueue, ShouldBeUniqueUntilProcessing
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
        $contributionService->expirePendingChanges();
    }
}
